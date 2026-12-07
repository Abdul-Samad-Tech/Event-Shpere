<?php

namespace Database\Seeders;

use App\Constants\AppConstant;
use App\Constants\RoleConstant;
use App\Models\EventCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EssentialDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('UTC');

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@eventsphere.test'],
            [
                'name' => 'EventSphere Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => $now,
                'points' => 0,
            ]
        );
        $admin->syncRoles([RoleConstant::ROLE_ADMIN]);

        $organizer = User::query()->updateOrCreate(
            ['email' => 'organizer@eventsphere.test'],
            [
                'name' => 'Campus Organizer',
                'password' => Hash::make('password'),
                'email_verified_at' => $now,
                'points' => 0,
            ]
        );
        $organizer->syncRoles([RoleConstant::ROLE_ORGANIZER]);

        $participant = User::query()->updateOrCreate(
            ['email' => 'participant@eventsphere.test'],
            [
                'name' => 'Campus Participant',
                'password' => Hash::make('password'),
                'email_verified_at' => $now,
                'points' => 0,
            ]
        );
        $participant->syncRoles([RoleConstant::ROLE_PARTICIPANT]);

        $categories = [
            ['name' => 'Technology', 'color' => '#0f766e'],
            ['name' => 'Arts & Culture', 'color' => '#e85d4c'],
            ['name' => 'Sports', 'color' => '#0369a1'],
            ['name' => 'Career', 'color' => '#b45309'],
            ['name' => 'Workshops', 'color' => '#7c3aed'],
            ['name' => 'Social', 'color' => '#be185d'],
            ['name' => 'Academic', 'color' => '#1d4ed8'],
            ['name' => 'Community', 'color' => '#15803d'],
        ];

        foreach ($categories as $category) {
            EventCategory::query()->updateOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'description' => $category['name'].' events for '.AppConstant::APP_NAME,
                    'color' => $category['color'],
                ]
            );
        }
    }
}
