<?php

namespace Database\Factories;

use App\Constants\AppConstant;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);
        $startAt = Carbon::parse(fake()->dateTimeBetween('+1 day', '+30 days'));

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::random(6),
            'description' => fake()->paragraphs(2, true),
            'event_category_id' => EventCategory::factory(),
            'venue' => fake()->streetName().' Hall',
            'location' => fake()->address(),
            'start_at' => $startAt,
            'end_at' => $startAt->copy()->addHours(fake()->numberBetween(1, 6)),
            'capacity' => AppConstant::DEFAULT_EVENT_CAPACITY,
            'status' => EventStatus::Pending,
            'organizer_id' => User::factory(),
            'cover_image' => null,
            'created_by' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventStatus::Approved,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventStatus::Pending,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventStatus::Completed,
        ]);
    }
}
