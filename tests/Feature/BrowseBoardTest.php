<?php

namespace Tests\Feature;

use App\Constants\BrowseConstant;
use App\Enums\RegistrationStatus;
use App\Livewire\Events\BrowseEvents;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\DisplayTime;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class BrowseBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_chips_and_the_venue_placeholder_come_from_constants(): void
    {
        $this->event('Hall Talk', 2);

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->assertSee(BrowseConstant::PLACEHOLDER_VENUE)
            ->assertSee(BrowseConstant::LABEL_CHIP_TODAY)
            ->assertSee(BrowseConstant::LABEL_CHIP_WEEK)
            ->assertSee(BrowseConstant::LABEL_CHIP_SEATS)
            ->assertSee(BrowseConstant::LABEL_CHIP_SAVED)
            ->assertSee(BrowseConstant::LABEL_CHIP_INTERESTS)
            ->assertSee(BrowseConstant::LABEL_TIMELINE)
            ->assertSee(BrowseConstant::LABEL_REGISTER)
            ->assertSee(BrowseConstant::LABEL_GESTURE_HINT);
    }

    public function test_today_chip_keeps_events_that_overlap_today(): void
    {
        $now = Carbon::now('UTC');
        $this->eventAt('Live Hall', $now->copy()->subHour(), $now->copy()->addHours(4));
        $this->eventAt('Later Hall', $now->copy()->addDays(12), $now->copy()->addDays(12)->addHours(2));

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->call('toggleChip', BrowseConstant::CHIP_TODAY)
            ->assertSet('when', BrowseConstant::WHEN_TODAY)
            ->assertSee('Live Hall')
            ->assertDontSee('Later Hall');
    }

    public function test_a_live_event_becomes_the_hero_card(): void
    {
        $now = Carbon::now('UTC');
        $this->eventAt('Live Hall', $now->copy()->subHour(), $now->copy()->addHours(5));
        $this->event('Later Hall', 6);

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->assertSee(BrowseConstant::LABEL_HAPPENING)
            ->assertSee('es-bento-size-hero');
    }

    public function test_an_event_ending_within_three_hours_is_closing_soon(): void
    {
        $now = Carbon::now('UTC');
        $this->eventAt('Closing Hall', $now->copy()->subMinutes(20), $now->copy()->addMinutes(40));

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->assertSee(BrowseConstant::LABEL_CLOSING)
            ->assertDontSee(BrowseConstant::LABEL_HAPPENING);
    }

    public function test_timeline_groups_events_by_day(): void
    {
        $start = Carbon::now('UTC')->addDays(4)->setTime(15, 0);
        $this->eventAt('Morning Fair', $start, $start->copy()->addHours(2));
        $label = $start->copy()->timezone(DisplayTime::timezone())->format(BrowseConstant::DATE_DAY);

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->set('view', BrowseConstant::VIEW_TIMELINE)
            ->assertSee('Morning Fair')
            ->assertSee($label)
            ->assertSet('view', BrowseConstant::VIEW_TIMELINE);
    }

    public function test_the_last_view_is_restored_when_the_url_omits_it(): void
    {
        session([BrowseConstant::SESSION_VIEW => BrowseConstant::VIEW_TIMELINE]);

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->assertSet('view', BrowseConstant::VIEW_TIMELINE);
    }

    public function test_an_explicit_view_in_the_url_wins_over_the_remembered_view(): void
    {
        session([BrowseConstant::SESSION_VIEW => BrowseConstant::VIEW_TIMELINE]);

        Livewire::withQueryParams(['view' => BrowseConstant::VIEW_LIST])
            ->withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->assertSet('view', BrowseConstant::VIEW_LIST);
    }

    public function test_seats_left_hides_full_events(): void
    {
        $full = $this->event('Full Hall', 3);
        $full->update(['capacity' => 1]);
        EventRegistration::factory()->create([
            'event_id' => $full->id,
            'status' => RegistrationStatus::Registered,
        ]);
        $this->event('Open Hall', 4);

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->set('seats', true)
            ->assertSee('Open Hall')
            ->assertDontSee('Full Hall');
    }

    public function test_my_interests_uses_onboarding_categories(): void
    {
        $music = EventCategory::factory()->create(['name' => 'Music Lab']);
        $sports = EventCategory::factory()->create(['name' => 'Sports Lab']);
        $user = User::factory()->create(['interest_category_ids' => [$music->id]]);
        Event::factory()->approved()->create([
            'title' => 'Music Night',
            'event_category_id' => $music->id,
        ]);
        Event::factory()->approved()->create([
            'title' => 'Sports Night',
            'event_category_id' => $sports->id,
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(BrowseEvents::class)
            ->set('interests', true)
            ->assertSee('Music Night')
            ->assertDontSee('Sports Night');
    }

    public function test_an_empty_date_filter_suggests_the_closest_events(): void
    {
        $this->event('Later Fair', 14);
        $yesterday = Carbon::now('UTC')->subDay()->toDateString();

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->set('date_from', $yesterday)
            ->set('date_to', $yesterday)
            ->assertSee(BrowseConstant::LABEL_RELAX_DATE)
            ->assertSee('Later Fair')
            ->call('relax', BrowseConstant::RELAX_DATE)
            ->assertSet('date_from', '')
            ->assertSet('when', '');
    }

    public function test_an_empty_category_suggests_the_nearby_category(): void
    {
        $music = EventCategory::factory()->create(['name' => 'Alpha Music']);
        $sports = EventCategory::factory()->create(['name' => 'Beta Sports']);
        Event::factory()->approved()->create([
            'title' => 'Sports Night',
            'event_category_id' => $sports->id,
        ]);

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->set('category_id', (string) $music->id)
            ->assertSee('Sports Night')
            ->assertSee('Try Beta Sports');
    }

    public function test_swipe_bookmark_saves_without_removing_an_existing_bookmark(): void
    {
        $user = User::factory()->create();
        $event = $this->event('Saved Hall', 2);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(BrowseEvents::class)
            ->call('bookmark', $event->id)
            ->call('bookmark', $event->id);

        $this->assertSame(1, $user->bookmarkedEvents()->whereKey($event->id)->count());
    }

    public function test_the_register_button_action_registers_the_viewer(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $event = $this->event('Seat Hall', 2);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(BrowseEvents::class)
            ->call('register', $event->id)
            ->assertSee(BrowseConstant::MESSAGE_REGISTERED);

        $this->assertTrue($user->registrations()->where('event_id', $event->id)->where('status', RegistrationStatus::Registered)->exists());
    }

    private function event(string $title, int $days): Event
    {
        $start = Carbon::now('UTC')->addDays($days)->setTime(15, 0);

        return $this->eventAt($title, $start, $start->copy()->addHours(2));
    }

    private function eventAt(string $title, Carbon $start, Carbon $end): Event
    {
        return Event::factory()->approved()->create([
            'title' => $title,
            'start_at' => $start,
            'end_at' => $end,
        ]);
    }
}
