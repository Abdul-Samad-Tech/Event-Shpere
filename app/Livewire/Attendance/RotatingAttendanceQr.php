<?php

namespace App\Livewire\Attendance;

use App\Constants\EventLocationConstant;
use App\Constants\QrConstant;
use App\Constants\RoleConstant;
use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Services\OrganizerInsightsService;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class RotatingAttendanceQr extends Component
{
    public int $registrationId;

    public bool $flip = false;

    public bool $checkedIn = false;

    public string $eventTitle = 'Event pass';

    public function mount(int $registrationId, bool $flip = false): void
    {
        $this->registrationId = $registrationId;
        $this->flip = $flip;
    }

    public function render(QrCodeService $qrCodeService, OrganizerInsightsService $insights): View
    {
        $registration = $this->authorizedRegistration();
        $user = auth()->user();

        if ($user !== null && (int) $registration->user_id === (int) $user->id) {
            $insights->markPassOpened($registration);
            $registration->refresh();
        }

        $svg = $qrCodeService->svgForRegistration($registration);
        $this->checkedIn = $registration->attendance?->checked_in_at !== null;
        $this->eventTitle = (string) ($registration->event?->title ?? 'Event pass');
        $event = $registration->event;
        $startsAt = $event?->start_at;
        $rotationSeconds = QrConstant::ROTATION_SECONDS;
        $secondsRemaining = $qrCodeService->secondsRemaining();
        $countdownPercent = (int) round(($secondsRemaining / $rotationSeconds) * 100);

        return view('livewire.attendance.rotating-attendance-qr', [
            'svg' => $svg,
            'secondsRemaining' => $secondsRemaining,
            'rotationSeconds' => $rotationSeconds,
            'countdownPercent' => $countdownPercent,
            'rotatingLabel' => QrConstant::LABEL_ROTATING,
            'secondsLabel' => QrConstant::LABEL_SECONDS_LEFT,
            'screenshotHint' => QrConstant::LABEL_SCREENSHOT_HINT,
            'holderName' => (string) ($registration->user?->name ?? ''),
            'venueName' => (string) ($event?->venue ?? ''),
            'locationName' => (string) ($event?->location ?? ''),
            'venueLabel' => EventLocationConstant::LABEL_VENUE,
            'locationLabel' => EventLocationConstant::LABEL_LOCATION,
            'eventWhen' => $startsAt === null ? '' : $startsAt->timezone('UTC')->format('M j, Y g:i A').' UTC',
            'tapReveal' => QrConstant::LABEL_TAP_REVEAL,
            'readyLabel' => QrConstant::LABEL_READY,
            'checkedInLabel' => QrConstant::LABEL_CHECKED_IN,
            'gatePassLabel' => QrConstant::LABEL_GATE_PASS,
            'flipHint' => QrConstant::LABEL_FLIP_HINT,
            'holderLabel' => QrConstant::LABEL_HOLDER,
        ]);
    }

    private function authorizedRegistration(): EventRegistration
    {
        $registration = EventRegistration::query()
            ->with(['attendance', 'event', 'user'])
            ->findOrFail($this->registrationId);

        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $isOwner = (int) $registration->user_id === (int) $user->id;
        $isOrganizer = (int) $registration->event?->organizer_id === (int) $user->id;
        $isAdmin = $user->hasRole(RoleConstant::ROLE_ADMIN);

        if (! $isOwner && ! $isOrganizer && ! $isAdmin) {
            abort(403);
        }

        if ($registration->status !== RegistrationStatus::Registered) {
            abort(404);
        }

        return $registration;
    }
}
