<?php

namespace Database\Factories;

use App\Constants\TeamConstant;
use App\Models\Event;
use App\Models\EventTeam;
use App\Models\EventTeamMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventTeamMember>
 */
class EventTeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_team_id' => EventTeam::factory(),
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'role' => TeamConstant::ROLE_MEMBER,
            'joined_at' => now('UTC'),
        ];
    }
}
