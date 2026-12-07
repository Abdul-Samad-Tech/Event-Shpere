<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventTeam;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EventTeam>
 */
class EventTeamFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->unique()->words(2, true),
            'leader_id' => User::factory(),
            'invite_token' => Str::random(40),
            'invite_expires_at' => now('UTC')->addHours(72),
        ];
    }
}
