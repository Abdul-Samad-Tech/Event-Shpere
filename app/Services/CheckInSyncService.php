<?php

namespace App\Services;

use App\Constants\DoorOpsConstant;
use App\Constants\QrConstant;
use App\Constants\RoleConstant;
use App\Enums\RegistrationStatus;
use App\Exceptions\QrVerificationException;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Types\CheckInRosterItem;
use App\Types\OfflineCheckInItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;

class CheckInSyncService
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
    ) {}

    public function canScan(User $user, Event $event): bool
    {
        $isOwner = (int) $event->organizer_id === (int) $user->id;
        $isAdmin = $user->hasRole(RoleConstant::ROLE_ADMIN);

        return $isOwner || $isAdmin;
    }

    /**
     * @return array{eventId: int, rotationSeconds: int, items: list<array{attendanceId: int, displayName: string, secret: string, checkedIn: bool}>}
     */
    public function roster(Event $event): array
    {
        /** @var Collection<int, Attendance> $rows */
        $rows = Attendance::query()
            ->with('registration.user', 'registration.team')
            ->whereHas('registration', function ($query) use ($event): void {
                $query->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->get();

        $items = [];

        foreach ($rows as $attendance) {
            $secret = (string) $attendance->qr_code_hash;

            if ($secret === '') {
                continue;
            }

            $item = new CheckInRosterItem(
                attendanceId: (int) $attendance->id,
                displayName: (string) ($attendance->registration?->user?->name ?? 'Attendee'),
                secret: $secret,
                checkedIn: $attendance->checked_in_at !== null,
                teamId: $attendance->registration?->team_id === null ? null : (int) $attendance->registration->team_id,
            );
            $items[] = $item->toArray();
        }

        return [
            'eventId' => (int) $event->id,
            'rotationSeconds' => QrConstant::ROTATION_SECONDS,
            'items' => $items,
        ];
    }

    /**
     * @param  list<OfflineCheckInItem>  $items
     * @return array{accepted: int, skipped: int}
     */
    public function sync(Event $event, User $scanner, array $items): array
    {
        $accepted = 0;
        $skipped = 0;

        foreach ($items as $item) {
            $attendance = Attendance::query()->with('registration')->find($item->attendanceId);

            if ($attendance?->registration?->team_id !== null) {
                $skipped++;

                continue;
            }

            try {
                $this->qrCodeService->verifyAndCheckIn(
                    $item->payload,
                    $scanner,
                    $event,
                    true,
                    DoorOpsConstant::normalizeGate($item->gate),
                );
                $accepted++;
            } catch (QrVerificationException|ModelNotFoundException|InvalidArgumentException|RuntimeException) {
                $skipped++;
            }
        }

        return [
            'accepted' => $accepted,
            'skipped' => $skipped,
        ];
    }
}
