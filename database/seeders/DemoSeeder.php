<?php

namespace Database\Seeders;

use App\Constants\DemoConstant;
use App\Constants\DoorOpsConstant;
use App\Constants\RoleConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventAnnouncement;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\Feedback;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $organizer = User::query()->where('email', DemoConstant::ORGANIZER_EMAIL)->first();
        $admin = User::query()->where('email', 'admin@eventsphere.test')->first();
        $participant = User::query()->where('email', DemoConstant::PARTICIPANT_EMAIL)->first();

        if ($organizer === null || $admin === null || $participant === null) {
            throw new \RuntimeException('Run EssentialDataSeeder before the demo seeder.');
        }

        $this->clearDemoRows();

        $students = $this->students();
        $poster = DemoPoster::make();
        $staging = storage_path('app/demo-posters');

        if ($poster === null) {
            $this->command?->warn('GD or a TrueType font is missing, so demo events will not get cover images.');
        } elseif (! is_dir($staging)) {
            mkdir($staging, 0777, true);
        }

        foreach ($this->events() as $definition) {
            $category = EventCategory::query()->where('name', $definition['category'])->first();

            if ($category === null) {
                $this->command?->warn('Skipped '.$definition['title'].' because its category is missing.');

                continue;
            }

            $slug = DemoConstant::SLUG_PREFIX.Str::slug($definition['title']);
            $cover = $poster instanceof DemoPoster
                ? $this->cover($poster, $staging, $slug, $definition, (string) $category->color)
                : null;

            $event = Event::query()->create([
                'title' => $definition['title'],
                'slug' => $slug,
                'description' => $definition['description'],
                'event_category_id' => $category->id,
                'venue' => $definition['venue'],
                'location' => $definition['location'],
                'start_at' => $definition['start_at'],
                'end_at' => $definition['end_at'],
                'capacity' => $definition['capacity'],
                'status' => $definition['status'],
                'organizer_id' => $organizer->id,
                'created_by' => $admin->id,
                'cover_image' => $cover,
            ]);

            if ($poster instanceof DemoPoster) {
                $this->gallery($poster, $event, $staging, (string) $category->color);
            }

            $this->crowd($event, $definition, $students, $participant, $organizer);
        }

        $this->command?->info('Demo events, registrations, check-ins, and feedback are ready.');
    }

    private function clearDemoRows(): void
    {
        Event::query()
            ->withTrashed()
            ->where('slug', 'like', DemoConstant::SLUG_PREFIX.'%')
            ->get()
            ->each(function (Event $event): void {
                $event->clearMediaCollection('gallery');

                if (filled($event->cover_image)) {
                    Storage::disk('public')->delete($event->cover_image);
                }

                $event->forceDelete();
            });

        foreach (Storage::disk('public')->files(DemoConstant::COVER_DIRECTORY) as $path) {
            if (str_starts_with(basename($path), DemoConstant::SLUG_PREFIX)) {
                Storage::disk('public')->delete($path);
            }
        }

        User::query()
            ->where('email', 'like', '%'.DemoConstant::EMAIL_DOMAIN)
            ->delete();
    }

    /**
     * @param  array{title: string, venue: string, category: string}  $definition
     */
    private function cover(DemoPoster $poster, string $staging, string $slug, array $definition, string $color): string
    {
        $file = $staging.DIRECTORY_SEPARATOR.$slug.'-cover.jpg';
        $poster->write($file, $definition['title'], $definition['venue'], $definition['category'], $color);
        $stored = DemoConstant::COVER_DIRECTORY.'/'.$slug.'.jpg';
        Storage::disk('public')->put($stored, (string) file_get_contents($file));

        return $stored;
    }

    private function gallery(DemoPoster $poster, Event $event, string $staging, string $color): void
    {
        foreach (['Hall', 'Crowd'] as $index => $label) {
            $name = $event->slug.'-'.$label.'.jpg';
            $file = $staging.DIRECTORY_SEPARATOR.$name;
            $poster->write($file, $event->title, $label, 'Gallery', $this->shiftHex($color, ($index + 1) * 24));
            $event->addMedia($file)
                ->usingName($event->title.' — '.$label)
                ->usingFileName(strtolower($name))
                ->toMediaCollection('gallery');
        }
    }

    /**
     * @param  array{registered: int, checked_in: int, feedback: int, waitlist: int, offered: int, live_scans: bool, announcement: ?string}  $definition
     * @param  list<User>  $students
     */
    private function crowd(Event $event, array $definition, array $students, User $participant, User $organizer): void
    {
        $attendees = array_slice($students, 0, $definition['registered']);

        if ($definition['registered'] > 0) {
            $attendees[] = $participant;
        }
        $gates = DoorOpsConstant::GATES;

        foreach (array_values($attendees) as $index => $user) {
            $registration = EventRegistration::query()->create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'status' => RegistrationStatus::Registered,
                'registered_at' => Carbon::now()->subDays(3)->addHours($index),
            ]);

            if ($index < $definition['checked_in']) {
                $minutesAgo = $definition['live_scans'] ? ($index + 1) * 2 : 0;
                Attendance::query()->create([
                    'registration_id' => $registration->id,
                    'checked_in_at' => $definition['live_scans']
                        ? Carbon::now()->subMinutes($minutesAgo)
                        : $event->start_at?->copy()->addMinutes(15 + ($index * 4)),
                    'gate' => $gates[$index % count($gates)],
                    'qr_code_hash' => hash('sha256', DemoConstant::SLUG_PREFIX.$registration->id),
                ]);
            }

            if ($index < $definition['feedback']) {
                Feedback::query()->create([
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                    'rating' => $index % 5 === 0 ? 4 : 5,
                    'comment' => $this->comments()[$index % count($this->comments())],
                ]);
            }
        }

        foreach (array_slice($students, $definition['registered'], $definition['waitlist']) as $user) {
            EventRegistration::query()->create([
                'event_id' => $event->id,
                'user_id' => $user->id,
                'status' => RegistrationStatus::Waitlisted,
                'registered_at' => Carbon::now()->subHours(6),
            ]);
        }

        if ($definition['offered'] > 0) {
            $offered = $students[$definition['registered'] + $definition['waitlist']] ?? null;

            if ($offered instanceof User) {
                EventRegistration::query()->create([
                    'event_id' => $event->id,
                    'user_id' => $offered->id,
                    'status' => RegistrationStatus::Offered,
                    'registered_at' => Carbon::now()->subHour(),
                    'claim_expires_at' => Carbon::now()->addMinutes(12),
                ]);
            }
        }

        if (filled($definition['announcement'])) {
            EventAnnouncement::query()->create([
                'event_id' => $event->id,
                'user_id' => $organizer->id,
                'body' => $definition['announcement'],
            ]);
        }
    }

    /**
     * @return list<User>
     */
    private function students(): array
    {
        $people = [
            'Ayesha Rahman',
            'Bilal Hussain',
            'Chloe Martins',
            'Danish Iqbal',
            'Elena Vasquez',
            'Farhan Ali',
            'Grace Okonkwo',
            'Hassan Raza',
            'Imani Brooks',
            'Jamal Siddiqui',
        ];

        $users = [];

        foreach ($people as $index => $name) {
            $email = Str::slug($name).DemoConstant::EMAIL_DOMAIN;
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(DemoConstant::PASSWORD),
                'email_verified_at' => Carbon::now(),
                'onboarded_at' => Carbon::now(),
                'points' => 40 + ($index * 15),
            ]);
            $user->syncRoles([RoleConstant::ROLE_PARTICIPANT]);
            $users[] = $user;
        }

        return $users;
    }

    /**
     * @return list<array{
     *     title: string,
     *     description: string,
     *     category: string,
     *     venue: string,
     *     location: string,
     *     start_at: Carbon,
     *     end_at: Carbon,
     *     capacity: int,
     *     status: EventStatus,
     *     registered: int,
     *     checked_in: int,
     *     feedback: int,
     *     waitlist: int,
     *     offered: int,
     *     live_scans: bool,
     *     announcement: ?string
     * }>
     */
    private function events(): array
    {
        $now = Carbon::now();

        return [
            [
                'title' => 'Campus Lab Night',
                'description' => 'A live evening of demos in the main lab. Doors are open, seats are filling, and the check-in desk is scanning tickets now.',
                'category' => 'Technology',
                'venue' => 'Innovation Lab, Building A',
                'location' => 'Main Campus',
                'start_at' => $now->copy()->subHour(),
                'end_at' => $now->copy()->addHours(2),
                'capacity' => 80,
                'status' => EventStatus::Approved,
                'registered' => 7,
                'checked_in' => 5,
                'feedback' => 0,
                'waitlist' => 0,
                'offered' => 0,
                'live_scans' => true,
                'announcement' => 'North gate is moving faster. Keep your rotating ticket open.',
            ],
            [
                'title' => 'Courtyard Recital',
                'description' => 'Strings, a short poetry set, and tea in the courtyard after sunset. Bring a jacket; the chairs are outside.',
                'category' => 'Arts & Culture',
                'venue' => 'East Courtyard',
                'location' => 'Arts Quad',
                'start_at' => $now->copy()->addHours(5)->minute(0),
                'end_at' => $now->copy()->addHours(7)->minute(0),
                'capacity' => 120,
                'status' => EventStatus::Approved,
                'registered' => 6,
                'checked_in' => 0,
                'feedback' => 0,
                'waitlist' => 0,
                'offered' => 0,
                'live_scans' => false,
                'announcement' => null,
            ],
            [
                'title' => 'Portfolio Studio',
                'description' => 'A morning clinic for resumes, portfolios, and the first five minutes of an interview. Laptops welcome.',
                'category' => 'Career',
                'venue' => 'Seminar Room 2, Business School',
                'location' => 'South Campus',
                'start_at' => $now->copy()->addDay()->setTime(9, 30),
                'end_at' => $now->copy()->addDay()->setTime(12, 0),
                'capacity' => 40,
                'status' => EventStatus::Approved,
                'registered' => 5,
                'checked_in' => 0,
                'feedback' => 0,
                'waitlist' => 1,
                'offered' => 0,
                'live_scans' => false,
                'announcement' => null,
            ],
            [
                'title' => 'House Finals',
                'description' => 'The last matches of the house tournament: basketball at noon and football under the lights.',
                'category' => 'Sports',
                'venue' => 'Sports Complex',
                'location' => 'North Fields',
                'start_at' => $now->copy()->addDays(3)->setTime(12, 0),
                'end_at' => $now->copy()->addDays(3)->setTime(20, 0),
                'capacity' => 9,
                'status' => EventStatus::Approved,
                'registered' => 8,
                'checked_in' => 0,
                'feedback' => 0,
                'waitlist' => 1,
                'offered' => 1,
                'live_scans' => false,
                'announcement' => 'The offered seat expires in a few minutes. Claim it from your dashboard.',
            ],
            [
                'title' => 'Clay and Code',
                'description' => 'A small workshop that pairs a hand-built cup with a page on the campus site. Twelve seats, then a waitlist.',
                'category' => 'Workshops',
                'venue' => 'Studio 4, Design Block',
                'location' => 'West Wing',
                'start_at' => $now->copy()->addDays(6)->setTime(14, 0),
                'end_at' => $now->copy()->addDays(6)->setTime(17, 0),
                'capacity' => 9,
                'status' => EventStatus::Approved,
                'registered' => 8,
                'checked_in' => 0,
                'feedback' => 0,
                'waitlist' => 1,
                'offered' => 0,
                'live_scans' => false,
                'announcement' => null,
            ],
            [
                'title' => 'Night Market',
                'description' => 'Food stalls, a student radio booth, and a short set from the campus band on the green.',
                'category' => 'Social',
                'venue' => 'Central Green',
                'location' => 'Main Campus',
                'start_at' => $now->copy()->addDays(2)->setTime(18, 30),
                'end_at' => $now->copy()->addDays(2)->setTime(22, 0),
                'capacity' => 200,
                'status' => EventStatus::Approved,
                'registered' => 6,
                'checked_in' => 0,
                'feedback' => 0,
                'waitlist' => 0,
                'offered' => 0,
                'live_scans' => false,
                'announcement' => null,
            ],
            [
                'title' => 'Research Poster Hour',
                'description' => 'Last week’s poster hour. Attendees checked in at three gates and left notes for the speakers.',
                'category' => 'Academic',
                'venue' => 'Atrium, Library',
                'location' => 'Academic Block',
                'start_at' => $now->copy()->subDays(5)->setTime(11, 0),
                'end_at' => $now->copy()->subDays(5)->setTime(13, 0),
                'capacity' => 90,
                'status' => EventStatus::Approved,
                'registered' => 8,
                'checked_in' => 6,
                'feedback' => 5,
                'waitlist' => 0,
                'offered' => 0,
                'live_scans' => false,
                'announcement' => 'Thank you for staying through the last poster. Certificates are with attendance.',
            ],
            [
                'title' => 'Riverbank Cleanup',
                'description' => 'Gloves, bags, and a slow walk along the campus canal. The group met at the boathouse and finished before lunch.',
                'category' => 'Community',
                'venue' => 'Boathouse Lawn',
                'location' => 'Canal Path',
                'start_at' => $now->copy()->subDays(12)->setTime(8, 30),
                'end_at' => $now->copy()->subDays(12)->setTime(12, 0),
                'capacity' => 60,
                'status' => EventStatus::Approved,
                'registered' => 7,
                'checked_in' => 6,
                'feedback' => 4,
                'waitlist' => 0,
                'offered' => 0,
                'live_scans' => false,
                'announcement' => null,
            ],
            [
                'title' => 'Guest Lecture Hold',
                'description' => 'A visiting lecturer is pencilled in. The session stays pending until the hall booking is confirmed.',
                'category' => 'Academic',
                'venue' => 'Lecture Hall 1',
                'location' => 'Academic Block',
                'start_at' => $now->copy()->addDays(9)->setTime(15, 0),
                'end_at' => $now->copy()->addDays(9)->setTime(16, 30),
                'capacity' => 100,
                'status' => EventStatus::Pending,
                'registered' => 0,
                'checked_in' => 0,
                'feedback' => 0,
                'waitlist' => 0,
                'offered' => 0,
                'live_scans' => false,
                'announcement' => null,
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function comments(): array
    {
        return [
            'The hall was easy to find and the check-in line moved.',
            'I liked the short talks. The last one ran long, and that was fine.',
            'Clear signs, a real seat, and the ticket scanned on the first try.',
            'Good crowd. I would come back for the next one in this series.',
            'The venue matched the listing, and the hosts answered questions.',
        ];
    }

    private function shiftHex(string $hex, int $amount): string
    {
        $hex = ltrim($hex, '#');
        $channels = [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];

        return sprintf(
            '#%02x%02x%02x',
            max(0, min(255, $channels[0] + $amount)),
            max(0, min(255, $channels[1] + (int) ($amount / 2))),
            max(0, min(255, $channels[2] - (int) ($amount / 3))),
        );
    }
}
