<?php

namespace App\Livewire\Attendance;

use App\Constants\DoorOpsConstant;
use App\Constants\QrConstant;
use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Constants\TeamConstant;
use App\Constants\UiConstant;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventTeam;
use App\Models\EventTeamMember;
use App\Services\QrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.eventsphere')]
class QrScanner extends Component
{
    public Event $event;

    public string $toastMessage = '';

    public string $toastType = '';

    public ?int $rosterTeamId = null;

    /**
     * @var list<int|string>
     */
    public array $presentMemberIds = [];

    public string $rosterGate = DoorOpsConstant::GATE_MAIN;

    public function mount(Event $event): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $isOwner = (int) $event->organizer_id === (int) $user->id;
        $isAdmin = $user->hasRole(RoleConstant::ROLE_ADMIN);

        if (! $isOwner && ! $isAdmin) {
            abort(403);
        }

        $this->event = $event;
    }

    public function checkIn(string $hash, string $gate, QrCodeService $qrCodeService): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->toast(UiConstant::TOAST_ERROR, 'You must be signed in to check in attendees.');

            return;
        }

        $hash = trim($hash);

        if ($hash === '') {
            $this->toast(UiConstant::TOAST_ERROR, 'Empty QR code scanned.');

            return;
        }

        try {
            $attendance = $qrCodeService->previewAttendance($hash, $this->event);
            $teamId = $attendance->registration?->team_id;

            if ($teamId !== null) {
                $scannedUserId = (int) $attendance->registration?->user_id;
                $this->rosterGate = DoorOpsConstant::normalizeGate($gate);

                if ($this->rosterTeamId !== (int) $teamId) {
                    $this->presentMemberIds = [$scannedUserId];
                } elseif (! in_array($scannedUserId, array_map('intval', $this->presentMemberIds), true)) {
                    $this->presentMemberIds[] = $scannedUserId;
                }

                $this->rosterTeamId = (int) $teamId;
                $this->toast(UiConstant::TOAST_WARNING, TeamConstant::MESSAGE_ROSTER);

                return;
            }

            $qrCodeService->checkInAttendance(
                $attendance,
                $user,
                $this->event,
                DoorOpsConstant::normalizeGate($gate),
            );
            $attendeeName = (string) ($attendance->registration?->user?->name ?? 'Attendee');
            $this->toast(UiConstant::TOAST_SUCCESS, "{$attendeeName} checked in successfully.");
            $this->dispatch('attendee-checked-in');
        } catch (ModelNotFoundException) {
            $this->toast(UiConstant::TOAST_ERROR, 'Invalid QR code.');
        } catch (InvalidArgumentException $exception) {
            $this->toast(UiConstant::TOAST_WARNING, $exception->getMessage());
        } catch (RuntimeException $exception) {
            $this->toast(UiConstant::TOAST_ERROR, $exception->getMessage());
        }
    }

    public function checkInPresent(QrCodeService $qrCodeService): void
    {
        $user = auth()->user();

        if ($user === null || $this->rosterTeamId === null) {
            return;
        }

        $selected = array_map('intval', $this->presentMemberIds);

        if ($selected === []) {
            $this->toast(UiConstant::TOAST_WARNING, TeamConstant::MESSAGE_NONE_PRESENT);

            return;
        }

        $team = EventTeam::query()
            ->whereKey($this->rosterTeamId)
            ->where('event_id', $this->event->id)
            ->first();

        if ($team === null) {
            $this->closeRoster();

            return;
        }

        $checkedIn = 0;

        $registrations = EventRegistration::query()
            ->with('attendance')
            ->where('team_id', $team->id)
            ->where('status', RegistrationStatus::Registered)
            ->whereIn('user_id', $selected)
            ->get();

        foreach ($registrations as $registration) {
            $attendance = $registration->attendance;

            if ($attendance === null || $attendance->checked_in_at !== null) {
                continue;
            }

            try {
                $qrCodeService->checkInAttendance($attendance, $user, $this->event, $this->rosterGate);
                $checkedIn++;
            } catch (InvalidArgumentException $exception) {
                $this->toast(UiConstant::TOAST_WARNING, $exception->getMessage());
            }
        }

        if ($checkedIn > 0) {
            $this->toast(UiConstant::TOAST_SUCCESS, $checkedIn === 1 ? '1 member checked in.' : "{$checkedIn} members checked in.");
            $this->dispatch('attendee-checked-in');
        }

        $this->closeRoster();
    }

    public function closeRoster(): void
    {
        $this->rosterTeamId = null;
        $this->presentMemberIds = [];
    }

    public function render(): View
    {
        return view('livewire.attendance.qr-scanner', [
            'rosterUrl' => route(RouteConstant::EVENTS_CHECKIN_ROSTER, $this->event),
            'syncUrl' => route(RouteConstant::EVENTS_CHECKIN_SYNC, $this->event),
            'rotationSeconds' => QrConstant::ROTATION_SECONDS,
            'offlineReadyLabel' => QrConstant::LABEL_OFFLINE_READY,
            'offlinePendingLabel' => QrConstant::LABEL_OFFLINE_PENDING,
            'gates' => DoorOpsConstant::gateLabels(),
            'defaultGate' => DoorOpsConstant::GATE_MAIN,
            'gateStorageKey' => DoorOpsConstant::GATE_STORAGE_PREFIX.$this->event->id,
            'gateLabel' => DoorOpsConstant::LABEL_GATE,
            'syncLabels' => [
                'ready' => DoorOpsConstant::LABEL_SYNC_READY,
                'waiting' => DoorOpsConstant::LABEL_SYNC_WAITING,
                'done' => DoorOpsConstant::LABEL_SYNC_DONE,
                'failed' => DoorOpsConstant::LABEL_SYNC_FAILED,
            ],
            'flashOk' => DoorOpsConstant::LABEL_FLASH_OK,
            'flashBad' => DoorOpsConstant::LABEL_FLASH_BAD,
            'roster' => $this->roster(),
        ]);
    }

    /**
     * @return array{name: string, members: list<array{user_id: int, name: string, registered: bool, checked_in: bool}>}|null
     */
    private function roster(): ?array
    {
        if ($this->rosterTeamId === null) {
            return null;
        }

        $team = EventTeam::query()
            ->whereKey($this->rosterTeamId)
            ->where('event_id', $this->event->id)
            ->with(['members.user'])
            ->first();

        if ($team === null) {
            return null;
        }

        $registrations = EventRegistration::query()
            ->with('attendance')
            ->where('team_id', $team->id)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->get()
            ->keyBy('user_id');

        return [
            'name' => $team->name,
            'members' => $team->members->map(function (EventTeamMember $member) use ($registrations): array {
                $registration = $registrations->get($member->user_id);

                return [
                    'user_id' => (int) $member->user_id,
                    'name' => (string) ($member->user?->name ?? 'Member'),
                    'registered' => $registration?->status === RegistrationStatus::Registered,
                    'checked_in' => $registration?->attendance?->checked_in_at !== null,
                ];
            })->values()->all(),
        ];
    }

    private function toast(string $type, string $message): void
    {
        $this->toastType = $type;
        $this->toastMessage = $message;
    }
}
