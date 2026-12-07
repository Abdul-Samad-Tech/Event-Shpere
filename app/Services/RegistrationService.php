<?php

namespace App\Services;

use App\Constants\GamificationConstant;
use App\Constants\TeamConstant;
use App\Constants\WaitlistConstant;
use App\Enums\QuestType;
use App\Enums\RegistrationStatus;
use App\Events\SeatCountUpdated;
use App\Jobs\PromoteFromWaitlistJob;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventTeam;
use App\Models\EventTeamMember;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use App\Notifications\WaitlistOfferNotification;
use Carbon\Carbon;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegistrationService
{
    public function __construct(
        private readonly GamificationService $gamificationService,
        private readonly QrCodeService $qrCodeService,
        private readonly QuestService $questService,
    ) {}

    public function register(User $user, Event $event): EventRegistration
    {
        if ($event->isTeamEvent()) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_TEAM_ONLY);
        }

        try {
            $registration = DB::transaction(function () use ($user, $event): EventRegistration {
                return $this->createOrReactivateRegistration($user, $event);
            });
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException('You are already registered or waitlisted for this event.');
        }

        $registration->load('event');

        if ($registration->status === RegistrationStatus::Registered) {
            $user->notify(new RegistrationConfirmedNotification($registration));
            $this->questService->complete($user, $event, QuestType::ClaimSeat);
        }

        $this->broadcastSeatCount($registration->event);

        return $registration;
    }

    /**
     * @return EloquentCollection<int, EventRegistration>
     */
    public function registerTeam(EventTeam $team): EloquentCollection
    {
        try {
            $registrations = DB::transaction(function () use ($team): EloquentCollection {
                $event = Event::query()->whereKey($team->event_id)->lockForUpdate()->firstOrFail();

                if (! $event->isTeamEvent()) {
                    throw new InvalidArgumentException(TeamConstant::MESSAGE_INDIVIDUAL);
                }

                $members = EventTeamMember::query()
                    ->where('event_team_id', $team->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                $members->load('user');

                $count = $members->count();
                $minimum = (int) ($event->team_size_min ?? 1);
                $maximum = (int) $event->team_size_max;

                if ($count < $minimum || $count > $maximum) {
                    throw new InvalidArgumentException(TeamConstant::MESSAGE_NOT_READY);
                }

                $existing = EventRegistration::query()
                    ->where('event_id', $event->id)
                    ->whereIn('user_id', $members->pluck('user_id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('user_id');

                foreach ($existing as $row) {
                    if ($row->status !== RegistrationStatus::Cancelled) {
                        throw new InvalidArgumentException(TeamConstant::MESSAGE_ALREADY);
                    }
                }

                $status = $this->seatsRemaining($event) >= $count
                    ? RegistrationStatus::Registered
                    : RegistrationStatus::Waitlisted;
                $registeredAt = Carbon::now('UTC');
                $created = new EloquentCollection;

                foreach ($members as $member) {
                    $registration = $existing->get($member->user_id) ?? new EventRegistration;
                    $registration->event_id = $event->id;
                    $registration->user_id = $member->user_id;
                    $registration->team_id = $team->id;
                    $registration->status = $status;
                    $registration->registered_at = $registeredAt;
                    $registration->claim_expires_at = null;
                    $registration->save();

                    if ($member->user !== null) {
                        $registration->setRelation('user', $member->user);
                    }

                    if ($status === RegistrationStatus::Registered && $member->user !== null) {
                        $this->finalizeRegisteredAttendance($member->user, $registration);
                    }

                    $created->push($registration);
                }

                return $created;
            });
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_ALREADY);
        }

        foreach ($registrations as $registration) {
            if ($registration->status !== RegistrationStatus::Registered || $registration->user === null) {
                continue;
            }

            $registration->user->notify(new RegistrationConfirmedNotification($registration));
            $this->questService->complete($registration->user, $registration->event ?? $team->event, QuestType::ClaimSeat);
        }

        $event = $team->event ?? Event::query()->find($team->event_id);

        if ($event !== null) {
            $this->broadcastSeatCount($event);
        }

        return $registrations;
    }

    public function cancel(EventRegistration $registration): void
    {
        if ($registration->status === RegistrationStatus::Cancelled) {
            throw new InvalidArgumentException('Registration is already cancelled.');
        }

        $rows = $registration->team_id === null
            ? new EloquentCollection([$registration])
            : EventRegistration::query()
                ->where('team_id', $registration->team_id)
                ->where('status', '!=', RegistrationStatus::Cancelled)
                ->get();

        $this->cancelRows($rows);
    }

    public function releaseMember(EventRegistration $registration): void
    {
        if ($registration->status === RegistrationStatus::Cancelled) {
            return;
        }

        $this->cancelRows(new EloquentCollection([$registration]));
    }

    public function seatsRemaining(Event $event): int
    {
        return max(0, (int) $event->capacity - $this->heldSeats($event));
    }

    /**
     * @param  list<int>  $skipIds
     */
    public function offerNextWaitlisted(Event $event, array $skipIds = []): ?EventRegistration
    {
        /** @var EloquentCollection<int, EventRegistration>|null $offered */
        $offered = DB::transaction(function () use ($event, $skipIds): ?EloquentCollection {
            Event::query()->whereKey($event->getKey())->lockForUpdate()->firstOrFail();

            if ($this->activeOffer($event) !== null || $this->seatsRemaining($event) <= 0) {
                return null;
            }

            $excluded = $skipIds;

            while (true) {
                $next = EventRegistration::query()
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Waitlisted)
                    ->when($excluded !== [], fn ($query) => $query->whereNotIn('id', $excluded))
                    ->orderBy('registered_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($next === null) {
                    return null;
                }

                $unit = $this->waitlistUnit($next);

                if ($this->seatsRemaining($event) < $unit->count()) {
                    $excluded = array_values(array_unique([...$excluded, ...$unit->modelKeys()]));

                    continue;
                }

                $expires = Carbon::now('UTC')->addMinutes(WaitlistConstant::CLAIM_MINUTES);

                foreach ($unit as $registration) {
                    $registration->status = RegistrationStatus::Offered;
                    $registration->claim_expires_at = $expires;
                    $registration->save();
                }

                $unit->load(['user', 'event']);

                return $unit;
            }
        });

        if ($offered === null || $offered->isEmpty()) {
            return null;
        }

        foreach ($offered as $registration) {
            $registration->user?->notify(new WaitlistOfferNotification($registration));
        }

        $first = $offered->first();

        if ($first !== null) {
            PromoteFromWaitlistJob::dispatch($event, (int) $first->id)
                ->delay(Carbon::now('UTC')->addMinutes(WaitlistConstant::CLAIM_MINUTES));
            $this->broadcastSeatCount($event);
        }

        return $first;
    }

    public function expireDueClaims(Event $event): void
    {
        $expiredIds = DB::transaction(function () use ($event): array {
            $expired = EventRegistration::query()
                ->where('event_id', $event->id)
                ->where('status', RegistrationStatus::Offered)
                ->where('claim_expires_at', '<=', Carbon::now('UTC'))
                ->lockForUpdate()
                ->get();

            foreach ($expired as $registration) {
                $registration->status = RegistrationStatus::Waitlisted;
                $registration->claim_expires_at = null;
                $registration->registered_at = Carbon::now('UTC');
                $registration->save();
            }

            return $expired->modelKeys();
        });

        if ($expiredIds !== []) {
            $this->broadcastSeatCount($event);
        }

        $this->offerNextWaitlisted($event, $expiredIds);
    }

    public function claimOffer(User $user, Event $event): EventRegistration
    {
        /** @var list<int> $expiredIds */
        $expiredIds = [];
        /** @var list<EventRegistration> $claimed */
        $claimed = [];

        $registration = DB::transaction(function () use ($user, $event, &$expiredIds, &$claimed): ?EventRegistration {
            $registration = EventRegistration::query()
                ->where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($registration === null || $registration->status !== RegistrationStatus::Offered) {
                throw new InvalidArgumentException('There is no seat waiting for you to claim.');
            }

            $unit = $this->offerUnit($registration);
            $expired = $registration->claim_expires_at === null || $registration->claim_expires_at->lte(Carbon::now('UTC'));

            if ($expired) {
                foreach ($unit as $row) {
                    $row->status = RegistrationStatus::Waitlisted;
                    $row->claim_expires_at = null;
                    $row->registered_at = Carbon::now('UTC');
                    $row->save();
                    $expiredIds[] = (int) $row->id;
                }

                return null;
            }

            foreach ($unit as $row) {
                $row->status = RegistrationStatus::Registered;
                $row->claim_expires_at = null;
                $row->save();
                $member = $row->user ?? User::query()->find($row->user_id);

                if ($member !== null) {
                    $row->setRelation('user', $member);
                    $this->finalizeRegisteredAttendance($member, $row);
                }

                $claimed[] = $row;
            }

            return $registration->load('event');
        });

        if ($registration === null) {
            $this->offerNextWaitlisted($event, $expiredIds);

            throw new InvalidArgumentException(WaitlistConstant::MESSAGE_EXPIRED);
        }

        foreach ($claimed as $row) {
            if ($row->user === null) {
                continue;
            }

            $row->user->notify(new RegistrationConfirmedNotification($row));
            $this->questService->complete($row->user, $event, QuestType::ClaimSeat);
        }

        $this->broadcastSeatCount($event);

        return $registration;
    }

    public function promoteNextWaitlisted(Event $event): ?EventRegistration
    {
        return $this->offerNextWaitlisted($event);
    }

    private function createOrReactivateRegistration(User $user, Event $event): EventRegistration
    {
        $lockedEvent = Event::query()->whereKey($event->getKey())->lockForUpdate()->firstOrFail();

        $existing = EventRegistration::query()
            ->where('event_id', $lockedEvent->id)
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if ($existing !== null && $existing->status !== RegistrationStatus::Cancelled) {
            throw new InvalidArgumentException('You are already registered or waitlisted for this event.');
        }

        $status = $this->seatsRemaining($lockedEvent) > 0
            ? RegistrationStatus::Registered
            : RegistrationStatus::Waitlisted;

        $registration = $existing ?? new EventRegistration;
        $registration->event_id = $lockedEvent->id;
        $registration->user_id = $user->id;
        $registration->team_id = null;
        $registration->status = $status;
        $registration->registered_at = Carbon::now('UTC');
        $registration->claim_expires_at = null;
        $registration->save();

        if ($status === RegistrationStatus::Registered) {
            $this->finalizeRegisteredAttendance($user, $registration);
        }

        return $registration;
    }

    /**
     * @param  EloquentCollection<int, EventRegistration>  $rows
     */
    private function cancelRows(EloquentCollection $rows): void
    {
        $heldSeat = $rows->contains(fn (EventRegistration $row): bool => in_array($row->status, [
            RegistrationStatus::Registered,
            RegistrationStatus::Offered,
        ], true));

        $event = null;

        DB::transaction(function () use ($rows, &$event): void {
            foreach ($rows as $row) {
                $row->status = RegistrationStatus::Cancelled;
                $row->claim_expires_at = null;
                $row->save();
                $event ??= $row->event;
            }
        });

        if ($event === null) {
            return;
        }

        if ($heldSeat) {
            $this->offerNextWaitlisted($event);
        }

        $this->broadcastSeatCount($event);
    }

    private function finalizeRegisteredAttendance(User $user, EventRegistration $registration): void
    {
        $hadAttendance = Attendance::query()
            ->where('registration_id', $registration->id)
            ->exists();

        $this->createAttendanceStub($registration);

        if ($hadAttendance) {
            return;
        }

        $this->gamificationService->awardPoints(
            $user,
            GamificationConstant::POINTS_REGISTER,
            'event_registration'
        );
    }

    private function createAttendanceStub(EventRegistration $registration): Attendance
    {
        $existing = Attendance::query()
            ->where('registration_id', $registration->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return Attendance::query()->create([
            'registration_id' => $registration->id,
            'qr_code_hash' => $this->qrCodeService->generateHash($registration),
        ]);
    }

    /**
     * @return EloquentCollection<int, EventRegistration>
     */
    private function waitlistUnit(EventRegistration $head): EloquentCollection
    {
        if ($head->team_id === null) {
            return new EloquentCollection([$head]);
        }

        $unit = EventRegistration::query()
            ->where('event_id', $head->event_id)
            ->where('team_id', $head->team_id)
            ->where('status', RegistrationStatus::Waitlisted)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($unit->doesntContain(fn (EventRegistration $row): bool => (int) $row->id === (int) $head->id)) {
            $unit->prepend($head);
        }

        return $unit;
    }

    /**
     * @return EloquentCollection<int, EventRegistration>
     */
    private function offerUnit(EventRegistration $registration): EloquentCollection
    {
        if ($registration->team_id === null) {
            $registration->loadMissing('user');

            return new EloquentCollection([$registration]);
        }

        return EventRegistration::query()
            ->with('user')
            ->where('team_id', $registration->team_id)
            ->where('status', RegistrationStatus::Offered)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function heldSeats(Event $event): int
    {
        return EventRegistration::query()
            ->where('event_id', $event->id)
            ->where(function ($query): void {
                $query->where('status', RegistrationStatus::Registered)
                    ->orWhere(function ($query): void {
                        $query->where('status', RegistrationStatus::Offered)
                            ->where('claim_expires_at', '>', Carbon::now('UTC'));
                    });
            })
            ->count();
    }

    private function activeOffer(Event $event): ?EventRegistration
    {
        return EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Offered)
            ->where('claim_expires_at', '>', Carbon::now('UTC'))
            ->first();
    }

    private function broadcastSeatCount(Event $event): void
    {
        $registeredCount = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Registered)
            ->count();

        try {
            event(new SeatCountUpdated(
                eventId: (int) $event->id,
                seatsRemaining: $this->seatsRemaining($event),
                registeredCount: $registeredCount,
            ));
        } catch (BroadcastException) {
            // Seat counts stay on the page until the socket is reachable.
        }
    }
}
