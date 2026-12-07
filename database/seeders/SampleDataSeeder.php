<?php

namespace Database\Seeders;

use App\Enums\BadgeType;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventQuest;
use App\Models\EventRegistration;
use App\Models\Feedback;
use App\Models\QuestCompletion;
use App\Models\User;
use App\Models\UserBadge;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $participant = User::where('email', 'participant@eventsphere.test')->first();
        $events = Event::all();

        if ($events->isEmpty()) {
            $this->command->error('No events found. Please run SampleEventsSeeder first.');
            return;
        }

        // Create sample registrations
        foreach ($events->take(4) as $event) {
            EventRegistration::updateOrCreate(
                [
                    'event_id' => $event->id,
                    'user_id' => $participant->id,
                ],
                [
                    'status' => RegistrationStatus::Registered,
                    'registered_at' => Carbon::now()->subDays(rand(1, 5)),
                ]
            );
        }

        // Create sample feedback for completed events
        $completedEvents = $events->take(2);
        foreach ($completedEvents as $event) {
            Feedback::updateOrCreate(
                [
                    'event_id' => $event->id,
                    'user_id' => $participant->id,
                ],
                [
                    'rating' => rand(4, 5),
                    'comment' => 'Great event! Well organized and very informative.',
                ]
            );
        }

        // Create sample quests for events
        foreach ($events->take(3) as $event) {
            EventQuest::firstOrCreate(
                [
                    'event_id' => $event->id,
                    'code' => 'QUEST-' . strtoupper(substr(md5($event->id), 0, 6)),
                ],
                [
                    'title' => 'Explore ' . $event->title,
                    'hint' => 'Visit all the venue zones',
                    'points' => 50,
                ]
            );
        }

        // Award sample badges to participant
        $badges = [
            BadgeType::BronzeAttendee,
            BadgeType::SilverAttendee,
            BadgeType::FeedbackChampion,
        ];

        foreach ($badges as $badgeType) {
            UserBadge::updateOrCreate(
                [
                    'user_id' => $participant->id,
                    'badge_type' => $badgeType,
                ],
                [
                    'awarded_at' => Carbon::now()->subDays(rand(1, 10)),
                ]
            );
        }

        // Add points to participant
        $participant->points = 150;
        $participant->save();

        // Create additional demo users for leaderboard
        $demoUsers = [
            ['name' => 'Alex Johnson', 'email' => 'alex@demo.test', 'points' => 200],
            ['name' => 'Sarah Williams', 'email' => 'sarah@demo.test', 'points' => 180],
            ['name' => 'Mike Chen', 'email' => 'mike@demo.test', 'points' => 165],
            ['name' => 'Emily Davis', 'email' => 'emily@demo.test', 'points' => 145],
            ['name' => 'James Wilson', 'email' => 'james@demo.test', 'points' => 120],
        ];

        foreach ($demoUsers as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => bcrypt('password'),
                    'email_verified_at' => Carbon::now(),
                    'points' => $userData['points'],
                ]
            );
            
            // Assign participant role
            $user->syncRoles(['participant']);
        }

        $this->command->info('Sample data (registrations, feedback, quests, badges, users) created successfully!');
    }
}