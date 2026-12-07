<?php

namespace App\Livewire\Registration;

use App\Constants\PulseConstant;
use App\Constants\RouteConstant;
use App\Constants\ScheduleConflictConstant;
use App\Constants\ShowEventConstant;
use App\Constants\TeamConstant;
use App\Constants\WaitlistConstant;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventTeam;
use App\Models\EventTeamMember;
use App\Models\User;
use App\Services\EventLocationService;
use App\Services\EventScheduleService;
use App\Services\QrCodeService;
use App\Services\RegistrationService;
use App\Services\ScheduleConflictService;
use App\Services\TeamService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Component;

class RegisterButton extends Component
{
    public Event $event;

    public ?int $registrationId = null;

    public ?string $status = null;

    public string $flashMessage = '';

    public string $flashType = '';

    public ?string $claimExpiresAt = null;

    public string $teamName = '';

    public ?int $teamId = null;

    public ?int $undoRegistrationId = null;

    public function mount(Event $event): void
    {
        $this->event = $event;
        $this->refreshTeam();
        $this->refreshRegistration();
        app(RegistrationService::class)->expireDueClaims($event);
        $this->refreshRegistration();
    }

    public function register(RegistrationService $registrationService): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute(RouteConstant::LOGIN, navigate: true);

            return;
        }

        $this->refreshRegistration();

        if ($this->status === RegistrationStatus::Registered->value
            || $this->status === RegistrationStatus::Waitlisted->value
            || $this->status === RegistrationStatus::Offered->value) {
            $this->flashMessage = 'You are already registered or waitlisted for this event.';
            $this->flashType = 'error';

            return;
        }

        if ($this->event->isTeamEvent()) {
            $this->flashMessage = TeamConstant::MESSAGE_TEAM_ONLY;
            $this->flashType = 'error';

            return;
        }

        try {
            $registration = $registrationService->register($user, $this->event);
            $this->registrationId = $registration->id;
            $this->status = $registration->status->value;
            $this->flashMessage = $registration->status === RegistrationStatus::Waitlisted
                ? 'You have been added to the waitlist.'
                : 'You are registered for this event.';
            $this->flashType = 'success';
            $this->dispatch('registration-updated');
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
            $this->refreshRegistration();
        }
    }

    public function claim(RegistrationService $registrationService): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute(RouteConstant::LOGIN, navigate: true);

            return;
        }

        try {
            $registration = $registrationService->claimOffer($user, $this->event);
            $this->registrationId = $registration->id;
            $this->status = $registration->status->value;
            $this->claimExpiresAt = null;
            $this->flashMessage = WaitlistConstant::MESSAGE_CLAIMED;
            $this->flashType = 'success';
            $this->dispatch('registration-updated');
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
            $this->refreshRegistration();
        }
    }

    public function cancel(RegistrationService $registrationService): void
    {
        $user = auth()->user();

        if ($user === null || $this->registrationId === null) {
            return;
        }

        $registration = EventRegistration::query()
            ->whereKey($this->registrationId)
            ->where('user_id', $user->id)
            ->first();

        if ($registration === null) {
            $this->refreshRegistration();

            return;
        }

        try {
            $registrationService->cancel($registration);
            $this->undoRegistrationId = $registration->team_id === null ? $registration->id : null;
            $this->registrationId = null;
            $this->status = null;
            $this->flashMessage = 'Your registration has been cancelled.';
            $this->flashType = 'success';
            $this->dispatch('registration-updated');
            $this->dispatch('es-registration-cancelled', canUndo: $this->undoRegistrationId !== null);
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
            $this->refreshRegistration();
        }
    }

    public function undoCancel(RegistrationService $registrationService): void
    {
        $user = auth()->user();

        if ($user === null || $this->undoRegistrationId === null) {
            return;
        }

        $registration = EventRegistration::query()
            ->whereKey($this->undoRegistrationId)
            ->where('user_id', $user->id)
            ->first();

        if (! $registration instanceof EventRegistration
            || $registration->status !== RegistrationStatus::Cancelled) {
            $this->undoRegistrationId = null;
            $this->refreshRegistration();

            return;
        }

        try {
            $registrationService->register($user, $this->event);
            $this->undoRegistrationId = null;
            $this->flashMessage = ShowEventConstant::LABEL_RESTORED;
            $this->flashType = 'success';
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
        }

        $this->dispatch('registration-updated');
        $this->refreshRegistration();
    }

    public function createTeam(TeamService $teams): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute(RouteConstant::LOGIN, navigate: true);

            return;
        }

        $this->validate([
            'teamName' => ['required', 'string', 'max:'.TeamConstant::NAME_MAX],
        ]);

        try {
            $team = $teams->create($user, $this->event, $this->teamName);
            $this->teamId = $team->id;
            $this->flashMessage = TeamConstant::LABEL_YOUR_TEAM;
            $this->flashType = 'success';
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
        }
    }

    public function registerTeam(RegistrationService $registrationService): void
    {
        $user = auth()->user();
        $team = $this->teamId === null ? null : EventTeam::query()->find($this->teamId);

        if ($user === null || $team === null || (int) $team->leader_id !== (int) $user->id) {
            $this->flashMessage = TeamConstant::MESSAGE_NOT_LEADER;
            $this->flashType = 'error';

            return;
        }

        try {
            $rows = $registrationService->registerTeam($team);
            $own = $rows->firstWhere('user_id', $user->id);
            $this->registrationId = $own?->id;
            $this->status = $own?->status->value;
            $this->flashMessage = $own?->status === RegistrationStatus::Waitlisted
                ? TeamConstant::MESSAGE_WAITLISTED
                : TeamConstant::MESSAGE_REGISTERED;
            $this->flashType = 'success';
            $this->dispatch('registration-updated');
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
            $this->refreshRegistration();
        }
    }

    public function removeMember(int $userId, TeamService $teams): void
    {
        $user = auth()->user();
        $team = $this->teamId === null ? null : EventTeam::query()->find($this->teamId);
        $member = User::query()->find($userId);

        if ($user === null || $team === null || $member === null) {
            return;
        }

        try {
            $teams->removeMember($user, $team, $member);
            $this->flashMessage = TeamConstant::MESSAGE_REMOVED;
            $this->flashType = 'success';
            $this->refreshTeam();
            $this->refreshRegistration();
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
        }
    }

    public function render(
        EventLocationService $eventLocationService,
        RegistrationService $registrationService,
        EventScheduleService $schedule,
        ScheduleConflictService $conflicts,
        TeamService $teams,
        QrCodeService $qrCodeService,
    ): View {
        $user = auth()->user();
        $conflictTitles = $user === null
            ? []
            : $conflicts->conflictingEvents($user, $this->event)->pluck('title')->filter()->values()->all();
        $claimSeconds = 0;

        if ($this->claimExpiresAt !== null) {
            $claimSeconds = max(0, Carbon::parse($this->claimExpiresAt)->getTimestamp() - Carbon::now('UTC')->getTimestamp());
        }

        $team = $this->teamId === null
            ? null
            : EventTeam::query()->with(['members.user'])->find($this->teamId);
        $isLeader = $team !== null && $user !== null && (int) $team->leader_id === (int) $user->id;
        $memberCount = $team?->members->count() ?? 0;
        $minimum = (int) ($this->event->team_size_min ?? 1);
        $maximum = (int) ($this->event->team_size_max ?? 0);
        $inviteUrl = $team === null ? null : $teams->inviteUrl($team);

        return view('livewire.registration.register-button', [
            'locationLinks' => $eventLocationService->linksForEvent($this->event),
            'isTeamEvent' => $this->event->isTeamEvent(),
            'team' => $team,
            'isTeamLeader' => $isLeader,
            'teamReady' => $isLeader && $maximum > 0 && $memberCount >= $minimum && $memberCount <= $maximum,
            'removalOpen' => $this->event->isTeamEvent() && $this->event->teamDeadline()->greaterThan(Carbon::now('UTC')),
            'inviteUrl' => $inviteUrl,
            'inviteQr' => $inviteUrl !== null && $isLeader ? $qrCodeService->generateSvg($inviteUrl) : null,
            'seatsRemaining' => $registrationService->seatsRemaining($this->event),
            'conflictMessage' => $conflictTitles === [] ? null : ScheduleConflictConstant::message($conflictTitles),
            'claimSeconds' => $claimSeconds,
            'countdownSeconds' => $schedule->secondsUntilStart($this->event),
            'countdownStatus' => $schedule->status($this->event),
            'countdownLabel' => $schedule->label($this->event),
            'upcomingStatus' => PulseConstant::STATUS_UPCOMING,
            'liveStatus' => PulseConstant::STATUS_LIVE,
            'endedStatus' => PulseConstant::STATUS_ENDED,
            'liveLabel' => PulseConstant::LABEL_LIVE_NOW,
            'endedLabel' => PulseConstant::LABEL_ENDED,
        ]);
    }

    private function refreshRegistration(): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->registrationId = null;
            $this->status = null;
            $this->teamId = null;

            return;
        }

        $registration = EventRegistration::query()
            ->where('event_id', $this->event->id)
            ->where('user_id', $user->id)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->latest('registered_at')
            ->first();

        if ($registration === null) {
            $this->registrationId = null;
            $this->status = null;
            $this->claimExpiresAt = null;

            return;
        }

        $this->registrationId = $registration->id;
        $this->status = $registration->status->value;
        $this->claimExpiresAt = $registration->claim_expires_at?->toIso8601String();
    }

    private function refreshTeam(): void
    {
        $user = auth()->user();

        if ($user === null || ! $this->event->isTeamEvent()) {
            $this->teamId = null;

            return;
        }

        $teamId = EventTeamMember::query()
            ->where('event_id', $this->event->id)
            ->where('user_id', $user->id)
            ->value('event_team_id');
        $this->teamId = $teamId === null ? null : (int) $teamId;
    }
}
