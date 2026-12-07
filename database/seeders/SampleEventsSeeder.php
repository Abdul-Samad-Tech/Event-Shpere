<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SampleEventsSeeder extends Seeder
{
    public function run(): void
    {
        $organizer = User::where('email', 'organizer@eventsphere.test')->first();
        $admin = User::where('email', 'admin@eventsphere.test')->first();
        
        if (!$organizer || !$admin) {
            $this->command->error('Organizer or Admin user not found. Please run EssentialDataSeeder first.');
            return;
        }

        $categories = EventCategory::all();
        
        if ($categories->isEmpty()) {
            $this->command->error('No event categories found. Please run EssentialDataSeeder first.');
            return;
        }

        $events = [
            [
                'title' => 'Tech Innovation Summit 2026',
                'description' => 'Join us for the biggest technology event of the year featuring AI, blockchain, and emerging technologies. Network with industry leaders and discover the latest innovations.',
                'category' => 'Technology',
                'venue' => 'Main Auditorium, Building A',
                'location' => 'Campus Center',
                'start_at' => Carbon::now()->addDays(7)->setHour(9)->setMinute(0),
                'end_at' => Carbon::now()->addDays(7)->setHour(17)->setMinute(0),
                'capacity' => 200,
                'status' => EventStatus::Approved,
            ],
            [
                'title' => 'Art & Culture Exhibition',
                'description' => 'Explore the creative works of our talented students and faculty. This exhibition showcases paintings, sculptures, and digital art from various artists.',
                'category' => 'Arts & Culture',
                'venue' => 'Art Gallery, Building C',
                'location' => 'West Wing',
                'start_at' => Carbon::now()->addDays(3)->setHour(10)->setMinute(0),
                'end_at' => Carbon::now()->addDays(3)->setHour(18)->setMinute(0),
                'capacity' => 150,
                'status' => EventStatus::Approved,
            ],
            [
                'title' => 'Inter-College Sports Tournament',
                'description' => 'Annual sports competition featuring basketball, football, and tennis. Cheer for your college and witness thrilling matches.',
                'category' => 'Sports',
                'venue' => 'Sports Complex',
                'location' => 'North Campus',
                'start_at' => Carbon::now()->addDays(14)->setHour(8)->setMinute(0),
                'end_at' => Carbon::now()->addDays(16)->setHour(20)->setMinute(0),
                'capacity' => 500,
                'status' => EventStatus::Approved,
            ],
            [
                'title' => 'Career Development Workshop',
                'description' => 'Enhance your professional skills with expert guidance on resume building, interview techniques, and career planning.',
                'category' => 'Career',
                'venue' => 'Conference Room, Building B',
                'location' => 'Business School',
                'start_at' => Carbon::now()->addDays(5)->setHour(14)->setMinute(0),
                'end_at' => Carbon::now()->addDays(5)->setHour(17)->setMinute(0),
                'capacity' => 50,
                'status' => EventStatus::Approved,
            ],
            [
                'title' => 'Web Development Bootcamp',
                'description' => 'Intensive 2-day workshop on modern web development technologies including Laravel, React, and cloud deployment.',
                'category' => 'Workshops',
                'venue' => 'Computer Lab, Building D',
                'location' => 'Tech Hub',
                'start_at' => Carbon::now()->addDays(10)->setHour(9)->setMinute(0),
                'end_at' => Carbon::now()->addDays(11)->setHour(17)->setMinute(0),
                'capacity' => 30,
                'status' => EventStatus::Approved,
            ],
            [
                'title' => 'Social Networking Night',
                'description' => 'Meet new people, make friends, and enjoy music, food, and games. A perfect opportunity to socialize and network.',
                'category' => 'Social',
                'venue' => 'Student Center Hall',
                'location' => 'Main Campus',
                'start_at' => Carbon::now()->addDays(2)->setHour(19)->setMinute(0),
                'end_at' => Carbon::now()->addDays(2)->setHour(23)->setMinute(0),
                'capacity' => 100,
                'status' => EventStatus::Approved,
            ],
            [
                'title' => 'Academic Research Symposium',
                'description' => 'Present your research findings and learn from fellow scholars. Topics include science, humanities, and interdisciplinary studies.',
                'category' => 'Academic',
                'venue' => 'Lecture Hall, Building E',
                'location' => 'Academic Block',
                'start_at' => Carbon::now()->addDays(21)->setHour(9)->setMinute(0),
                'end_at' => Carbon::now()->addDays(21)->setHour(16)->setMinute(0),
                'capacity' => 80,
                'status' => EventStatus::Pending,
            ],
            [
                'title' => 'Community Service Day',
                'description' => 'Join us for a day of giving back to the community. Activities include tree planting, campus cleanup, and charity drives.',
                'category' => 'Community',
                'venue' => 'Campus Grounds',
                'location' => 'Multiple Locations',
                'start_at' => Carbon::now()->addDays(28)->setHour(8)->setMinute(0),
                'end_at' => Carbon::now()->addDays(28)->setHour(16)->setMinute(0),
                'capacity' => 300,
                'status' => EventStatus::Pending,
            ],
        ];

        foreach ($events as $eventData) {
            $category = $categories->firstWhere('name', $eventData['category']);
            
            Event::updateOrCreate(
                [
                    'slug' => \Illuminate\Support\Str::slug($eventData['title']),
                ],
                [
                    'title' => $eventData['title'],
                    'description' => $eventData['description'],
                    'event_category_id' => $category->id,
                    'venue' => $eventData['venue'],
                    'location' => $eventData['location'],
                    'start_at' => $eventData['start_at'],
                    'end_at' => $eventData['end_at'],
                    'capacity' => $eventData['capacity'],
                    'status' => $eventData['status'],
                    'organizer_id' => $organizer->id,
                    'created_by' => $admin->id,
                ]
            );
        }

        $this->command->info('Sample events created successfully!');
    }
}