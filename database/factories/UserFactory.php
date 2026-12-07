<?php

namespace Database\Factories;

use App\Constants\RoleConstant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'points' => 0,
            'avatar_path' => null,
            'google_id' => null,
            'onboarded_at' => now(),
            'interest_category_ids' => null,
            'preferred_bucket' => null,
            'locale' => null,
            'show_attendance' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function needsOnboarding(): static
    {
        return $this->state(fn (array $attributes): array => [
            'onboarded_at' => null,
            'interest_category_ids' => null,
            'preferred_bucket' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->assignRole(RoleConstant::ROLE_ADMIN);
        });
    }

    public function organizer(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->assignRole(RoleConstant::ROLE_ORGANIZER);
        });
    }

    public function participant(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->assignRole(RoleConstant::ROLE_PARTICIPANT);
        });
    }

    public function withPoints(int $points): static
    {
        return $this->state(fn (array $attributes): array => [
            'points' => $points,
        ]);
    }
}
