<?php

namespace Database\Factories;

use App\Models\Society;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Society>
 */
class SocietyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'logo' => null,
            'description' => fake()->paragraph(),
            'owner_id' => User::factory(),
        ];
    }
}
