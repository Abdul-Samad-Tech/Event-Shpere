<?php

namespace App\Services;

use App\Constants\DoorOpsConstant;
use App\Constants\GamificationConstant;
use App\Constants\QrConstant;
use App\Constants\UiConstant;
use App\Enums\QuestType;
use App\Enums\RegistrationStatus;
use App\Events\AttendeeCheckedIn;
use App\Events\CheckedInCountUpdated;
use App\Exceptions\QrVerificationException;
use App\Jobs\GenerateCertificateJob;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Types\AttendanceQrItem;
use App\Types\RotatingQrPayload;
use Carbon\Carbon;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    public function __construct(
        private readonly GamificationService $gamificationService,
        private readonly QuestService $questService,
    ) {}

    public function generateHash(EventRegistration $registration): string
    {
        $secret = (string) config('app.key');

        return hash_hmac('sha256', (string) $registration->getKey(), $secret);
    }

    public function generateSvg(string $contents): string
    {
        $svg = (string) QrCode::format('svg')->size(UiConstant::QR_SIZE)->generate($contents);
        $stripped = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);

        return $stripped ?? $svg;
    }

    public function currentWindow(): int
    {
        return intdiv(Carbon::now('UTC')->getTimestamp(), QrConstant::ROTATION_SECONDS);
    }

    public function secondsRemaining(): int
    {
        $mod = Carbon::now('UTC')->getTimestamp() % QrConstant::ROTATION_SECONDS;

        return $mod === 0 ? QrConstant::ROTATION_SECONDS : QrConstant::ROTATION_SECONDS - $mod;
    }

    public function ensureHash(EventRegistration $registration): string
    {
        $attendance = $registration->attendance;

        if ($attendance === null) {
            $attendance = Attendance::query()->create([
                'registration_id' => $registration->id,
                'qr_code_hash' => $this->generateHash($registration),
            ]);
            $registration->setRelation('attendance', $attendance);
        }

        if (! filled($attendance->qr_code_hash)) {
            $attendance->qr_code_hash = $this->generateHash($registration);
            $attendance->save();
        }

        return (string) $attendance->qr_code_hash;
    }

    public function rotatingPayload(EventRegistration $registration): string
    {
        $this->ensureHash($registration);
        $attendance = $registration->attendance;

        if ($attendance === null) {
            throw new RuntimeException('Attendance could not be prepared for QR.');
        }

        return $this->buildPayload($attendance, $this->currentWindow());
    }

    public function svgForRegistration(EventRegistration $registration): ?string
    {
        if ($registration->status !== RegistrationStatus::Registered) {
            return null;
        }

        return $this->generateSvg($this->rotatingPayload($registration));
    }

    /**
     * @return list<AttendanceQrItem>
     */
    public function cardsForUser(User $user): array
    {
        $registrations = EventRegistration::query()
            ->with(['event', 'attendance'])
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Registered)
            ->orderByDesc('registered_at')
            ->get();

        $items = [];

        foreach ($registrations as $registration) {
            $svg = $this->svgForRegistration($registration);

            if ($svg === null) {
                continue;
            }

            $checkedIn = $registration->attendance?->checked_in_at !== null;
            $items[] = new AttendanceQrItem(
                registrationId: (int) $registration->id,
                eventTitle: (string) ($registration->event?->title ?? 'Event'),
                statusLabel: $checkedIn ? 'Checked in' : 'Ready for check-in',
                svg: $svg,
                checkedIn: $checkedIn,
            );
        }

        return $items;
    }

    public function verifyAndCheckIn(string $rawPayload, User $scanner, Event $event, bool $idempotent = false, ?string $gate = null): Attendance
    {
        if ($scanner->getKey() === null) {
            throw new InvalidArgumentException('Scanner must be an authenticated user.');
        }

        $attendance = $this->attendanceFromPayload(trim($rawPayload));

        if ((int) $attendance->registration?->event_id !== (int) $event->id) {
            throw new InvalidArgumentException('This QR code belongs to a different event.');
        }

        if ($attendance->checked_in_at !== null) {
            if ($idempotent) {
                return $attendance;
            }

            throw new InvalidArgumentException('Attendee has already checked in.');
        }

        return $this->commitCheckIn($attendance, $event, DoorOpsConstant::normalizeGate($gate));
    }

    public function previewAttendance(string $rawPayload, Event $event): Attendance
    {
        $attendance = $this->attendanceFromPayload(trim($rawPayload));
        $attendance->loadMissing(['registration.user', 'registration.team']);

        if ((int) $attendance->registration?->event_id !== (int) $event->id) {
            throw new InvalidArgumentException('This QR code belongs to a different event.');
        }

        return $attendance;
    }

    public function checkInAttendance(Attendance $attendance, User $scanner, Event $event, ?string $gate = null): Attendance
    {
        if ($scanner->getKey() === null) {
            throw new InvalidArgumentException('Scanner must be an authenticated user.');
        }

        $attendance->loadMissing('registration');

        if ((int) $attendance->registration?->event_id !== (int) $event->id) {
            throw new InvalidArgumentException('This QR code belongs to a different event.');
        }

        if ($attendance->checked_in_at !== null) {
            throw new InvalidArgumentException('Attendee has already checked in.');
        }

        return $this->commitCheckIn($attendance, $event, DoorOpsConstant::normalizeGate($gate));
    }

    public function parsePayload(string $raw): RotatingQrPayload
    {
        $parts = explode('.', trim($raw));

        if (count($parts) !== 4 || $parts[0] !== QrConstant::PAYLOAD_PREFIX) {
            throw new QrVerificationException('Invalid rotating QR payload.');
        }

        if (! ctype_digit($parts[1]) || ! ctype_digit($parts[2])) {
            throw new QrVerificationException('Invalid rotating QR payload.');
        }

        $token = strtolower($parts[3]);

        if (strlen($token) !== QrConstant::TOKEN_LENGTH || ! ctype_xdigit($token)) {
            throw new QrVerificationException('Invalid rotating QR payload.');
        }

        return new RotatingQrPayload((int) $parts[1], (int) $parts[2], $token, trim($raw));
    }

    private function attendanceFromPayload(string $raw): Attendance
    {
        $parsed = $this->parsePayload($raw);
        $delta = $this->currentWindow() - $parsed->window;

        if ($delta < 0 || $delta > QrConstant::WINDOW_SKEW) {
            throw new QrVerificationException('This QR code has expired. Ask the attendee to show a fresh code.');
        }

        $attendance = Attendance::query()
            ->with(['registration.user', 'registration.event'])
            ->find($parsed->attendanceId);

        if ($attendance === null || ! filled($attendance->qr_code_hash)) {
            throw new ModelNotFoundException('Invalid QR code hash.');
        }

        $expected = $this->tokenFor((string) $attendance->qr_code_hash, (int) $attendance->id, $parsed->window);

        if (! hash_equals($expected, $parsed->token)) {
            throw new QrVerificationException('Invalid rotating QR payload.');
        }

        return $attendance;
    }

    private function commitCheckIn(Attendance $attendance, Event $event, string $gate): Attendance
    {
        $registration = $attendance->registration;

        if ($registration === null) {
            throw new RuntimeException('Attendance is missing its registration.');
        }

        $checkedInAt = Carbon::now('UTC');

        DB::transaction(function () use ($attendance, $checkedInAt, $gate, $registration): void {
            $attendance->checked_in_at = $checkedInAt;
            $attendance->gate = $gate;
            $attendance->save();

            $this->gamificationService->awardPoints(
                $registration->user,
                GamificationConstant::POINTS_ATTEND,
                'event_attendance'
            );
        });

        $attendance->refresh();
        $this->questService->complete($registration->user, $event, QuestType::TapGo);

        $totalCheckedIn = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($event): void {
                $query->where('event_id', $event->id);
            })
            ->count();

        try {
            event(new AttendeeCheckedIn(
                eventId: (int) $event->id,
                attendeeName: (string) $registration->user->name,
                checkedInAt: $checkedInAt->toIso8601String(),
                totalCheckedIn: $totalCheckedIn,
            ));

            event(new CheckedInCountUpdated(
                eventId: (int) $event->id,
                checkedInCount: $totalCheckedIn,
            ));
        } catch (BroadcastException) {
            // The door tally stays on polling until the socket is reachable.
        }

        try {
            GenerateCertificateJob::dispatchSync($registration);
        } catch (RuntimeException $exception) {
            report($exception);
        }

        return $attendance;
    }

    private function buildPayload(Attendance $attendance, int $window): string
    {
        $token = $this->tokenFor((string) $attendance->qr_code_hash, (int) $attendance->id, $window);

        return QrConstant::PAYLOAD_PREFIX.'.'.$attendance->id.'.'.$window.'.'.$token;
    }

    private function tokenFor(string $secret, int $attendanceId, int $window): string
    {
        $digest = hash_hmac('sha256', $attendanceId.'|'.$window, $secret);

        return substr($digest, 0, QrConstant::TOKEN_LENGTH);
    }
}
