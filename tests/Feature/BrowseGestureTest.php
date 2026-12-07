<?php

namespace Tests\Feature;

use App\Constants\BrowseConstant;
use App\Constants\GestureConstant;
use App\Constants\RouteConstant;
use App\Constants\ShowEventConstant;
use App\Constants\UiConstant;
use App\Livewire\Events\BrowseEvents;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BrowseGestureTest extends TestCase
{
    use RefreshDatabase;

    public function test_discover_buttons_save_and_skip_without_a_swipe(): void
    {
        $user = User::factory()->create();
        $alpha = $this->event('Alpha Hall', 1);
        $beta = $this->event('Beta Hall', 2);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(BrowseEvents::class)
            ->set('view', BrowseConstant::VIEW_DISCOVER)
            ->assertSee(GestureConstant::LABEL_SKIP)
            ->assertSee(BrowseConstant::LABEL_SAVE)
            ->assertSee(GestureConstant::LABEL_HINT_DISCOVER)
            ->assertSee(GestureConstant::LABEL_HINT_DISMISS)
            ->assertSee('Alpha Hall')
            ->call('skipEvent', $alpha->id)
            ->assertDontSee('Alpha Hall')
            ->assertSee('Beta Hall')
            ->call('saveAndAdvance', $beta->id)
            ->assertDontSee('Beta Hall');

        $this->assertTrue($user->bookmarkedEvents()->whereKey($beta->id)->exists());
        $this->assertFalse($user->bookmarkedEvents()->whereKey($alpha->id)->exists());
    }

    public function test_event_cards_expose_button_alternatives_for_each_gesture(): void
    {
        $this->event('Gamma Hall', 1);

        Livewire::withoutLazyLoading()
            ->test(BrowseEvents::class)
            ->assertSee(GestureConstant::LABEL_FILTERS)
            ->assertSee(GestureConstant::LABEL_REFRESH)
            ->assertSee(GestureConstant::LABEL_ACTIONS)
            ->assertSee(GestureConstant::LABEL_PULL)
            ->assertSee(GestureConstant::LABEL_HINT_PULL)
            ->assertSee(GestureConstant::LABEL_HINT_SWIPE_BOOKMARK)
            ->assertSee(GestureConstant::LABEL_HINT_LONG_PRESS)
            ->assertSee(BrowseConstant::LABEL_DISCOVER)
            ->assertSee(ShowEventConstant::LABEL_ADD_CALENDAR);
    }

    public function test_the_mobile_tab_bar_is_in_the_layout(): void
    {
        $this->get(route(RouteConstant::EVENTS_INDEX))
            ->assertOk()
            ->assertSee(GestureConstant::LABEL_HOME)
            ->assertSee(GestureConstant::LABEL_SCHEDULE)
            ->assertSee(GestureConstant::LABEL_PASS)
            ->assertSee(UiConstant::LABEL_PROFILE);
    }

    private function event(string $title, int $days): Event
    {
        $start = Carbon::now('UTC')->addDays($days);

        return Event::factory()->approved()->create([
            'title' => $title,
            'start_at' => $start,
            'end_at' => $start->copy()->addHours(2),
        ]);
    }
}
