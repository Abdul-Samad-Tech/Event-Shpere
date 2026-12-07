<?php

namespace App\Services;

use App\Constants\AppConstant;
use App\Constants\SessionConstant;
use App\Enums\RegistrationStatus;
use App\Events\SessionScheduleUpdated;
use App\Exceptions\SessionConflictException;
use App\Exceptions\SessionFullException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventSession;
use App\Models\User;
use App\Support\DisplayTime;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event as IcalEvent;

class SessionScheduleService
{
    public function __construct(private readonly ScheduleConflictService $conflicts) {}

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array{id: ?int, title: string, speaker_name: ?string, speaker_bio: ?string, track: ?string, room: ?string, starts_at: string, ends_at: string, capacity: ?int}>
     */
    public function normalize(array $rows): array
    {
        $clean = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            if (! is_array($row) || $this->blank($row)) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            $starts = trim((string) ($row['starts_at'] ?? ''));
            $ends = trim((string) ($row['ends_at'] ?? ''));

            if ($title === '') {
                $errors["sessions.{$index}.title"] = SessionConstant::MESSAGE_TITLE;
            }

            if ($starts === '' || $ends === '') {
                $errors["sessions.{$index}.ends_at"] = SessionConstant::MESSAGE_ENDS;

                continue;
            }

            $startAt = Carbon::parse($starts, 'UTC');
            $endAt = Carbon::parse($ends, 'UTC');

            if ($endAt->lte($startAt)) {
                $errors["sessions.{$index}.ends_at"] = SessionConstant::MESSAGE_ENDS;
            }

            $capacity = $row['capacity'] ?? null;
            $capacity = $capacity === '' || $capacity === null ? null : (int) $capacity;

            $clean[] = [
                'id' => filled($row['id'] ?? null) ? (int) $row['id'] : null,
                'title' => $title,
                'speaker_name' => $this->nullableString($row['speaker_name'] ?? null),
                'speaker_bio' => $this->nullableString($row['speaker_bio'] ?? null),
                'track' => $this->nullableString($row['track'] ?? null),
                'room' => $this->nullableString($row['room'] ?? null),
                'starts_at' => $startAt->utc()->format('Y-m-d H:i:s'),
                'ends_at' => $endAt->utc()->format('Y-m-d H:i:s'),
                'capacity' => $capacity,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $clean;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function sync(Event $event, array $rows): void
    {
        $clean = $this->normalize($rows);
        $keep = [];

        foreach ($clean as $row) {
            $payload = [
                'title' => $row['title'],
                'speaker_name' => $row['speaker_name'],
                'speaker_bio' => $row['speaker_bio'],
                'track' => $row['track'],
                'room' => $row['room'],
                'starts_at' => $row['starts_at'],
                'ends_at' => $row['ends_at'],
                'capacity' => $row['capacity'],
            ];

            $existing = $row['id'] === null
                ? null
                : $event->sessions()->whereKey($row['id'])->first();

            if ($existing instanceof EventSession) {
                $existing->update($payload);
                $keep[] = (int) $existing->id;

                continue;
            }

            $created = $event->sessions()->create($payload);
            $keep[] = (int) $created->id;
        }

        $remove = $event->sessions();

        if ($keep !== []) {
            $remove->whereNotIn('id', $keep);
        }

        $remove->get()->each(fn (EventSession $session) => $session->delete());
    }

    public function pick(User $user, EventSession $session, bool $acknowledgeConflict = false): void
    {
        if ($this->picked($user, $session)) {
            return;
        }

        $titles = $this->conflictTitles($user, $session);

        if ($titles !== [] && ! $acknowledgeConflict) {
            throw new SessionConflictException($titles);
        }

        DB::transaction(function () use ($user, $session): void {
            $locked = EventSession::query()->whereKey($session->id)->lockForUpdate()->first();

            if (! $locked instanceof EventSession) {
                throw new SessionFullException;
            }

            if ($this->isFull($locked)) {
                throw new SessionFullException;
            }

            $locked->pickers()->syncWithoutDetaching([$user->id]);
        });

        SessionScheduleUpdated::publish((int) $session->event_id);
    }

    public function unpick(User $user, EventSession $session): void
    {
        $session->pickers()->detach($user->id);
        SessionScheduleUpdated::publish((int) $session->event_id);
    }

    /**
     * @return list<string>
     */
    public function conflictTitles(User $user, EventSession $session): array
    {
        $sessionTitles = EventSession::query()
            ->whereKeyNot($session->id)
            ->whereHas('pickers', function ($query) use ($user): void {
                $query->where('users.id', $user->id);
            })
            ->get()
            ->filter(fn (EventSession $other): bool => $this->conflicts->rangesOverlap(
                $session->starts_at,
                $session->ends_at,
                $other->starts_at,
                $other->ends_at,
            ))
            ->pluck('title');

        $eventTitles = EventRegistration::query()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Registered)
            ->where('event_id', '!=', $session->event_id)
            ->with('event')
            ->get()
            ->map(fn (EventRegistration $registration): ?Event => $registration->event)
            ->filter()
            ->filter(fn (Event $event): bool => $this->conflicts->rangesOverlap(
                $session->starts_at,
                $session->ends_at,
                $event->start_at,
                $event->end_at,
            ))
            ->pluck('title');

        return $sessionTitles
            ->merge($eventTitles)
            ->filter(fn (mixed $title): bool => is_string($title) && $title !== '')
            ->unique()
            ->values()
            ->all();
    }

    public function isFull(EventSession $session): bool
    {
        if ($session->capacity === null) {
            return false;
        }

        return $session->pickers()->count() >= $session->capacity;
    }

    public function seatsRemaining(EventSession $session): ?int
    {
        if ($session->capacity === null) {
            return null;
        }

        return max(0, $session->capacity - $session->pickers()->count());
    }

    public function picked(User $user, EventSession $session): bool
    {
        return $session->pickers()->where('users.id', $user->id)->exists();
    }

    /**
     * @return array{now: ?EventSession, next: ?EventSession}
     */
    public function nowNext(Event $event, ?CarbonInterface $now = null): array
    {
        $moment = Carbon::parse($now ?? Carbon::now('UTC'))->utc();
        $sessions = $event->sessions()->orderBy('starts_at')->orderBy('id')->get();
        $current = $sessions->first(fn (EventSession $session): bool => $session->starts_at->lte($moment) && $session->ends_at->gt($moment));
        $next = $sessions->first(fn (EventSession $session): bool => $session->starts_at->gt($moment));

        return [
            'now' => $current instanceof EventSession ? $current : null,
            'next' => $next instanceof EventSession ? $next : null,
        ];
    }

    /**
     * @return Collection<int, EventSession>
     */
    public function picksOn(User $user, CarbonInterface $day): Collection
    {
        $zone = DisplayTime::timezone();
        $start = Carbon::parse($day->format('Y-m-d'), $zone)->startOfDay()->utc();
        $end = Carbon::parse($day->format('Y-m-d'), $zone)->endOfDay()->utc();

        return EventSession::query()
            ->with('event')
            ->whereHas('pickers', function ($query) use ($user): void {
                $query->where('users.id', $user->id);
            })
            ->where('starts_at', '<=', $end)
            ->where('ends_at', '>=', $start)
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get();
    }

    public function ics(User $user, CarbonInterface $day): string
    {
        $calendar = Calendar::create(AppConstant::APP_NAME);

        foreach ($this->picksOn($user, $day) as $session) {
            $session->loadMissing('event');
            $location = trim(implode(', ', array_filter([
                $session->room,
                $session->event?->venue,
            ])));

            $calendar->event(
                IcalEvent::create($session->title)
                    ->uniqueIdentifier('session-'.$session->id.'@eventsphere')
                    ->description(trim((string) $session->speaker_name."\n".$session->speaker_bio))
                    ->address($location)
                    ->startsAt(DateTimeImmutable::createFromInterface($session->starts_at))
                    ->endsAt(DateTimeImmutable::createFromInterface($session->ends_at))
            );
        }

        return $calendar->get();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function blank(array $row): bool
    {
        foreach (['title', 'speaker_name', 'speaker_bio', 'track', 'room', 'starts_at', 'ends_at', 'capacity'] as $key) {
            if (filled($row[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    private function nullableString(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
