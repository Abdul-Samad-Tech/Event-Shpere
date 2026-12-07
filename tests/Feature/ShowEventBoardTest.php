<?php

namespace Tests\Feature;

use App\Constants\GestureConstant;
use App\Constants\ProfileConstant;
use App\Constants\RecommendationConstant;
use App\Constants\ShowEventConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Livewire\Events\ShowEvent;
use App\Models\Event;
use App\Models\EventAnnouncement;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\AttendeeRosterService;
use App\Services\EventBrowseService;
use App\Services\EventScheduleService;
use App\Services\RecommendationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ShowEventBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_fit_reason_uses_interests_history_and_stays_quiet_without_either(): void
    {
        $workshops = EventCategory::factory()->create(['name' => 'Workshops']);
        $music = EventCategory::factory()->create(['name' => 'Music']);
        $reader = User::factory()->create([
            'interest_category_ids' => [$workshops->id],
        ]);
        $regular = User::factory()->create();
        $stranger = User::factory()->create();
        $evening = User::factory()->create([
            'preferred_bucket' => RecommendationConstant::BUCKET_EVENING,
        ]);

        $past = Event::factory()->approved()->create([
            'event_category_id' => $workshops->id,
            'start_at' => Carbon::parse('2026-10-01 09:00:00', 'Asia/Karachi')->utc(),
            'end_at' => Carbon::parse('2026-10-01 11:00:00', 'Asia/Karachi')->utc(),
        ]);
        EventRegistration::factory()->create([
            'event_id' => $past->id,
            'user_id' => $regular->id,
            'status' => RegistrationStatus::Registered,
        ]);

        $match = Event::factory()->approved()->create([
            'event_category_id' => $workshops->id,
            'start_at' => Carbon::parse('2026-12-02 23:15:00', 'Asia/Karachi')->utc(),
            'end_at' => Carbon::parse('2026-12-03 00:30:00', 'Asia/Karachi')->utc(),
        ]);
        $other = Event::factory()->approved()->create([
            'event_category_id' => $music->id,
            'start_at' => Carbon::parse('2026-12-02 23:15:00', 'Asia/Karachi')->utc(),
            'end_at' => Carbon::parse('2026-12-03 00:30:00', 'Asia/Karachi')->utc(),
        ]);
        $nightOut = Event::factory()->approved()->create([
            'event_category_id' => $music->id,
            'start_at' => Carbon::parse('2026-12-04 18:30:00', 'Asia/Karachi')->utc(),
            'end_at' => Carbon::parse('2026-12-04 20:30:00', 'Asia/Karachi')->utc(),
        ]);

        $recommendations = app(RecommendationService::class);

        $interest = $recommendations->fitReason($reader, $match);
        $history = $recommendations->fitReason($regular, $match);
        $none = $recommendations->fitReason($stranger, $other);
        $picked = $recommendations->fitReason($evening, $nightOut);

        $this->assertNotNull($interest);
        $this->assertStringContainsString(RecommendationConstant::REASON_INTEREST, $interest);
        $this->assertStringContainsString('Workshops', $interest);
        $this->assertNotNull($history);
        $this->assertStringContainsString('Workshops', $history);
        $this->assertStringContainsString('before', $history);
        $this->assertNull($none);
        $this->assertNull($recommendations->fitReason(null, $match));
        $this->assertNotNull($picked);
        $this->assertStringContainsString(RecommendationConstant::BUCKET_EVENING, $picked);
    }

    public function test_the_roster_lists_only_registered_people_who_opted_in(): void
    {
        $event = Event::factory()->approved()->create();
        $visible = User::factory()->create([
            'name' => 'Visible Quinn',
            'show_attendance' => true,
        ]);
        $hidden = User::factory()->create([
            'name' => 'Hidden Quinn',
            'show_attendance' => false,
        ]);
        $waiting = User::factory()->create([
            'name' => 'Waiting Quinn',
            'show_attendance' => true,
        ]);

        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $visible->id,
            'status' => RegistrationStatus::Registered,
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $hidden->id,
            'status' => RegistrationStatus::Registered,
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $waiting->id,
            'status' => RegistrationStatus::Waitlisted,
        ]);

        $roster = app(AttendeeRosterService::class)->going($event);

        $this->assertSame(['Visible Quinn'], $roster['people']->pluck('name')->all());
        $this->assertSame(0, $roster['extra']);
    }

    public function test_live_state_returns_now_next_and_the_latest_announcement_only_while_the_event_is_on(): void
    {
        $now = Carbon::now('UTC');
        $live = Event::factory()->approved()->create([
            'title' => 'Hall session',
            'start_at' => $now->copy()->subHour(),
            'end_at' => $now->copy()->addHour(),
        ]);
        $later = Event::factory()->approved()->create([
            'title' => 'After hours',
            'start_at' => $now->copy()->addHours(3),
            'end_at' => $now->copy()->addHours(5),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Already started',
            'start_at' => $now->copy()->subMinutes(10),
            'end_at' => $now->copy()->addHours(2),
        ]);
        Event::factory()->create([
            'title' => 'Still pending',
            'status' => EventStatus::Pending,
            'start_at' => $now->copy()->addHours(2),
            'end_at' => $now->copy()->addHours(4),
        ]);
        $author = User::factory()->create();
        EventAnnouncement::query()->create([
            'event_id' => $live->id,
            'user_id' => $author->id,
            'body' => 'First note',
        ]);
        EventAnnouncement::query()->create([
            'event_id' => $live->id,
            'user_id' => $author->id,
            'body' => 'Use the north gate',
        ]);

        $schedule = app(EventScheduleService::class);
        $state = $schedule->liveState($live);

        $this->assertNotNull($state);
        $this->assertSame('Hall session', $state['now']);
        $this->assertNotNull($state['next']);
        $this->assertSame($later->id, $state['next']->id);
        $this->assertSame('Use the north gate', $state['announcement']);

        $upcoming = Event::factory()->approved()->create([
            'start_at' => $now->copy()->addDay(),
            'end_at' => $now->copy()->addDay()->addHours(2),
        ]);
        $ended = Event::factory()->approved()->create([
            'start_at' => $now->copy()->subDays(2),
            'end_at' => $now->copy()->subDay(),
        ]);

        $this->assertNull($schedule->liveState($upcoming));
        $this->assertNull($schedule->liveState($ended));
    }

    public function test_related_events_stay_in_the_same_category(): void
    {
        $category = EventCategory::factory()->create();
        $other = EventCategory::factory()->create();
        $event = Event::factory()->approved()->create([
            'event_category_id' => $category->id,
        ]);
        $sibling = Event::factory()->approved()->create([
            'title' => 'Sibling studio',
            'event_category_id' => $category->id,
        ]);
        Event::factory()->approved()->create([
            'title' => 'Other hall',
            'event_category_id' => $other->id,
        ]);
        Event::factory()->create([
            'title' => 'Pending sibling',
            'event_category_id' => $category->id,
            'status' => EventStatus::Pending,
        ]);

        $titles = app(EventBrowseService::class)
            ->related($event)
            ->pluck('title')
            ->all();

        $this->assertSame(['Sibling studio'], $titles);
        $this->assertNotSame($event->id, $sibling->id);
    }

    public function test_the_show_page_renders_fit_roster_live_state_related_events_and_calendar(): void
    {
        $category = EventCategory::factory()->create(['name' => 'Studios']);
        $viewer = User::factory()->create([
            'interest_category_ids' => [$category->id],
        ]);
        $now = Carbon::now('UTC');
        $event = Event::factory()->approved()->create([
            'title' => 'Open studio',
            'event_category_id' => $category->id,
            'start_at' => $now->copy()->subMinutes(20),
            'end_at' => $now->copy()->addHour(),
        ]);
        $related = Event::factory()->approved()->create([
            'title' => 'Studio encore',
            'event_category_id' => $category->id,
            'start_at' => $now->copy()->addHours(4),
            'end_at' => $now->copy()->addHours(6),
        ]);
        $visible = User::factory()->create([
            'name' => 'Visible Quinn',
            'show_attendance' => true,
        ]);
        $hidden = User::factory()->create([
            'name' => 'Hidden Quinn',
            'show_attendance' => false,
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $visible->id,
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $hidden->id,
        ]);
        EventAnnouncement::query()->create([
            'event_id' => $event->id,
            'user_id' => $viewer->id,
            'body' => 'Use the north gate',
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($viewer)
            ->test(ShowEvent::class, ['event' => $event])
            ->assertSee(ShowEventConstant::LABEL_WHY_FITS)
            ->assertSee('Studios')
            ->assertSee('Visible Quinn')
            ->assertDontSee('Hidden Quinn')
            ->assertSee(ShowEventConstant::LABEL_NOW)
            ->assertSee(ShowEventConstant::LABEL_NEXT)
            ->assertSee($related->title)
            ->assertSee('Use the north gate')
            ->assertSee(ShowEventConstant::LABEL_ADD_CALENDAR)
            ->assertSee(ShowEventConstant::LABEL_RELATED)
            ->assertSee(GestureConstant::LABEL_HINT_SWIPE_TABS)
            ->assertSee(ShowEventConstant::LABEL_REGISTER);

        $this->assertNull(app(RecommendationService::class)->fitReason(null, $event));
    }

    public function test_profile_attendance_toggle_is_saved(): void
    {
        $user = User::factory()->create(['show_attendance' => false]);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee(ProfileConstant::LABEL_SHOW_GOING);

        Volt::actingAs($user)
            ->test('profile.update-profile-information-form')
            ->set('showAttendance', true)
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertTrue($user->refresh()->show_attendance);

        Volt::actingAs($user)
            ->test('profile.update-profile-information-form')
            ->set('showAttendance', false)
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertFalse($user->refresh()->show_attendance);
    }
}
