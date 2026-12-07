<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventRegistration>
 */
class EventRegistrationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory(),
            'status' => RegistrationStatus::Registered,
            'registered_at' => Carbon::now(),
            'claim_expires_at' => null,
        ];
    }

    public function registered(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RegistrationStatus::Registered,
        ]);
    }

    public function waitlisted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RegistrationStatus::Waitlisted,
        ]);
    }

    public function offered(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RegistrationStatus::Offered,
            'claim_expires_at' => Carbon::now()->addMinutes(15),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => RegistrationStatus::Cancelled,
        ]);
    }
}
