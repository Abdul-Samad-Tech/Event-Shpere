<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventSession>
 */
class EventSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = Carbon::parse(fake()->dateTimeBetween('+1 day', '+10 days'));

        return [
            'event_id' => Event::factory(),
            'title' => fake()->unique()->sentence(3),
            'speaker_name' => fake()->name(),
            'speaker_bio' => fake()->sentence(),
            'track' => fake()->randomElement(['Main', 'Research', 'Workshop']),
            'room' => fake()->bothify('Hall ?#'),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'capacity' => null,
        ];
    }
}
