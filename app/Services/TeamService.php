<?php

namespace App\Services;

use App\Constants\RouteConstant;
use App\Constants\TeamConstant;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventTeam;
use App\Models\EventTeamMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class TeamService
{
    public function __construct(private readonly RegistrationService $registrations) {}

    /**
     * @return array<string, list<string>>
     */
    public function fieldRules(): array
    {
        return [
            'team_size_min' => ['nullable', 'string', 'max:6'],
            'team_size_max' => ['nullable', 'string', 'max:6'],
            'team_deadline_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{team_size_min: ?int, team_size_max: ?int, team_deadline_at: ?Carbon}
     */
    public function settingsFromInput(array $input, ?int $capacity = null): array
    {
        $min = $this->optionalInt($input['team_size_min'] ?? null, 'team_size_min');
        $max = $this->optionalInt($input['team_size_max'] ?? null, 'team_size_max');

        if (($min === null) xor ($max === null)) {
            throw ValidationException::withMessages([
                'team_size_min' => TeamConstant::MESSAGE_SIZE_PAIR,
            ]);
        }

        if ($min !== null && $max !== null && ($max < $min || ($capacity !== null && $max > $capacity))) {
            throw ValidationException::withMessages([
                'team_size_max' => TeamConstant::MESSAGE_SIZE_RANGE,
            ]);
        }

        $deadline = $input['team_deadline_at'] ?? null;

        return [
            'team_size_min' => $min,
            'team_size_max' => $max,
            'team_deadline_at' => filled($deadline) ? Carbon::parse((string) $deadline, 'UTC') : null,
        ];
    }

    public function create(User $leader, Event $event, string $name): EventTeam
    {
        $name = trim($name);

        if (! $event->isTeamEvent()) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_INDIVIDUAL);
        }

        if ($name === '' || mb_strlen($name) > TeamConstant::NAME_MAX) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_NAME);
        }

        return DB::transaction(function () use ($leader, $event, $name): EventTeam {
            $this->assertCanJoinEvent($leader, $event);

            $team = EventTeam::query()->create([
                'event_id' => $event->id,
                'name' => $name,
                'leader_id' => $leader->id,
                'invite_token' => $this->uniqueToken(),
                'invite_expires_at' => Carbon::now('UTC')->addHours(TeamConstant::INVITE_HOURS),
            ]);

            $this->addMember($team, $leader, TeamConstant::ROLE_LEADER);

            return $team->load('members.user');
        });
    }

    public function join(User $user, string $token): EventTeam
    {
        $team = EventTeam::query()->where('invite_token', $token)->first();

        if ($team === null) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_INVITE_INVALID);
        }

        if ($team->invite_expires_at !== null && $team->invite_expires_at->lte(Carbon::now('UTC'))) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_EXPIRED);
        }

        $team->loadMissing('event');
        $event = $team->event;

        if ($event === null || ! $event->isTeamEvent()) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_INDIVIDUAL);
        }

        if ($event->teamDeadline()->lte(Carbon::now('UTC'))) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_DEADLINE);
        }

        return DB::transaction(function () use ($user, $team, $event): EventTeam {
            EventTeam::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            $count = $team->members()->lockForUpdate()->count();

            if ($count >= (int) $event->team_size_max) {
                throw new InvalidArgumentException(TeamConstant::MESSAGE_FULL);
            }

            $submitted = EventRegistration::query()
                ->where('team_id', $team->id)
                ->where('status', '!=', RegistrationStatus::Cancelled)
                ->exists();

            if ($submitted) {
                throw new InvalidArgumentException(TeamConstant::MESSAGE_CLOSED);
            }

            $this->assertCanJoinEvent($user, $event);
            $this->addMember($team, $user, TeamConstant::ROLE_MEMBER);

            return $team->fresh(['members.user', 'event']) ?? $team;
        });
    }

    public function removeMember(User $leader, EventTeam $team, User $member): void
    {
        if ((int) $team->leader_id !== (int) $leader->id) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_NOT_LEADER);
        }

        if ((int) $member->id === (int) $leader->id) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_KEEP_LEADER);
        }

        $team->loadMissing('event');
        $event = $team->event;

        if ($event === null || $event->teamDeadline()->lte(Carbon::now('UTC'))) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_DEADLINE);
        }

        $row = EventTeamMember::query()
            ->where('event_team_id', $team->id)
            ->where('user_id', $member->id)
            ->first();

        if ($row === null) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_NOT_ON_TEAM);
        }

        $registration = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('user_id', $member->id)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->first();

        if ($registration !== null) {
            $remaining = $team->members()->count() - 1;
            $minimum = (int) ($event->team_size_min ?? 1);

            if ($remaining < $minimum) {
                throw new InvalidArgumentException(TeamConstant::MESSAGE_BELOW_MIN);
            }

            $this->registrations->releaseMember($registration);
        }

        $row->delete();
    }

    public function inviteUrl(EventTeam $team): string
    {
        return route(RouteConstant::TEAMS_JOIN, ['token' => $team->invite_token]);
    }

    private function assertCanJoinEvent(User $user, Event $event): void
    {
        $exists = EventTeamMember::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($exists) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_ALREADY_ON_TEAM);
        }
    }

    private function addMember(EventTeam $team, User $user, string $role): void
    {
        try {
            EventTeamMember::query()->create([
                'event_team_id' => $team->id,
                'event_id' => $team->event_id,
                'user_id' => $user->id,
                'role' => $role,
                'joined_at' => Carbon::now('UTC'),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException(TeamConstant::MESSAGE_ALREADY_ON_TEAM);
        }
    }

    private function uniqueToken(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $token = Str::random(TeamConstant::TOKEN_LENGTH);

            if (! EventTeam::query()->where('invite_token', $token)->exists()) {
                return $token;
            }
        }

        throw new RuntimeException('Could not create a team invite.');
    }

    private function optionalInt(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $numeric = is_int($value) || (is_string($value) && ctype_digit($value));

        if (! $numeric || (int) $value < 1) {
            throw ValidationException::withMessages([
                $field => TeamConstant::MESSAGE_SIZE_RANGE,
            ]);
        }

        return (int) $value;
    }
}
