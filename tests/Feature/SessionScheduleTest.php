<?php

namespace Tests\Feature;

use App\Constants\SessionConstant;
use App\Exceptions\SessionConflictException;
use App\Exceptions\SessionFullException;
use App\Livewire\Events\EventAgenda;
use App\Livewire\Schedule\MySchedule;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventSession;
use App\Models\User;
use App\Services\SessionScheduleService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SessionScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_overlapping_picks_warn_and_can_still_be_added(): void
    {
        $user = User::factory()->create();
        $event = $this->fest();
        $opening = $this->makeSession($event, 'Opening keynote', '09:00', '10:00');
        $clash = $this->makeSession($event, 'Workshop clash', '09:30', '10:30');
        $later = $this->makeSession($event, 'Closing notes', '11:00', '12:00');
        $schedule = app(SessionScheduleService::class);

        $schedule->pick($user, $opening);

        try {
            $schedule->pick($user, $clash);
            $this->fail('An overlap should warn before it is saved.');
        } catch (SessionConflictException $exception) {
            $this->assertSame(['Opening keynote'], $exception->titles);
        }

        $this->assertFalse($clash->pickers()->where('users.id', $user->id)->exists());

        $schedule->pick($user, $clash, true);
        $schedule->pick($user, $later);

        $this->assertTrue($clash->pickers()->where('users.id', $user->id)->exists());
        $this->assertSame(3, $user->sessionPicks()->count());
    }

    public function test_a_registered_event_outside_this_fest_counts_as_a_conflict(): void
    {
        $user = User::factory()->create();
        $event = $this->fest();
        $session = $this->makeSession($event, 'Lab hour', '09:00', '10:00');
        $other = Event::factory()->approved()->create([
            'title' => 'Held workshop',
            'start_at' => Carbon::parse('2026-12-01 09:15:00', 'UTC'),
            'end_at' => Carbon::parse('2026-12-01 11:00:00', 'UTC'),
        ]);
        EventRegistration::factory()->create([
            'event_id' => $other->id,
            'user_id' => $user->id,
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);

        $titles = app(SessionScheduleService::class)->conflictTitles($user, $session);

        $this->assertSame(['Held workshop'], $titles);
    }

    public function test_a_full_session_cannot_take_another_pick(): void
    {
        $event = $this->fest();
        $session = $this->makeSession($event, 'Tiny room', '09:00', '10:00', 1);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $schedule = app(SessionScheduleService::class);

        $schedule->pick($first, $session);

        try {
            $schedule->pick($second, $session);
            $this->fail('A full session should refuse another pick.');
        } catch (SessionFullException) {
            $this->assertSame(1, $session->pickers()->count());
            $this->assertSame(0, $schedule->seatsRemaining($session->fresh()));
        }
    }

    public function test_an_open_session_can_hold_more_than_one_person(): void
    {
        $event = $this->fest();
        $session = $this->makeSession($event, 'Main hall', '09:00', '10:00');
        $schedule = app(SessionScheduleService::class);

        $schedule->pick(User::factory()->create(), $session);
        $schedule->pick(User::factory()->create(), $session);

        $this->assertSame(2, $session->pickers()->count());
        $this->assertNull($schedule->seatsRemaining($session->fresh()));
        $this->assertFalse($schedule->isFull($session->fresh()));
    }

    public function test_the_agenda_shows_the_conflict_before_saving_the_pick(): void
    {
        $user = User::factory()->create();
        $event = $this->fest();
        $opening = $this->makeSession($event, 'Opening keynote', '09:00', '10:00');
        $clash = $this->makeSession($event, 'Workshop clash', '09:30', '10:30');
        app(SessionScheduleService::class)->pick($user, $opening);

        Livewire::actingAs($user)
            ->test(EventAgenda::class, ['event' => $event])
            ->call('add', $clash->id)
            ->assertSee(SessionConstant::conflictMessage(['Opening keynote']))
            ->assertSee(SessionConstant::LABEL_ADD_ANYWAY);

        $this->assertFalse($clash->pickers()->where('users.id', $user->id)->exists());

        Livewire::actingAs($user)
            ->test(EventAgenda::class, ['event' => $event])
            ->call('confirm', $clash->id);

        $this->assertTrue($clash->pickers()->where('users.id', $user->id)->exists());
    }

    public function test_an_admin_can_open_sessions_on_the_event(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->admin()->create();
        $event = $this->fest();
        $this->makeSession($event, 'Opening keynote', '09:00', '10:00');

        $this->actingAs($admin)
            ->get('/admin/events/'.$event->slug.'/edit')
            ->assertOk()
            ->assertSee('Sessions')
            ->assertSee('SessionsRelationManager', false);
    }

    public function test_now_next_and_the_day_export_follow_the_picked_sessions(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:15:00', 'UTC'));
        $user = User::factory()->create();
        $event = $this->fest();
        $current = $this->makeSession($event, 'Live panel', '09:00', '10:00');
        $upcoming = $this->makeSession($event, 'Next panel', '10:30', '11:30');
        $schedule = app(SessionScheduleService::class);
        $schedule->pick($user, $current);
        $schedule->pick($user, $upcoming);

        $board = $schedule->nowNext($event);

        $this->assertSame($current->id, $board['now']?->id);
        $this->assertSame($upcoming->id, $board['next']?->id);

        $ics = $schedule->ics($user, Carbon::parse('2026-12-01', 'UTC'));
        $this->assertStringContainsString('Live panel', $ics);
        $this->assertStringContainsString('Next panel', $ics);

        $this->actingAs($user)
            ->get(route('schedule.ics', ['day' => '2026-12-01']))
            ->assertOk()
            ->assertHeader('content-type', 'text/calendar; charset=utf-8');

        Livewire::actingAs($user)
            ->test(MySchedule::class)
            ->set('day', '2026-12-01')
            ->assertSee('Live panel')
            ->assertSee('Next panel')
            ->assertSee(SessionConstant::LABEL_EXPORT);

        Carbon::setTestNow();
    }

    private function fest(): Event
    {
        return Event::factory()->approved()->create([
            'start_at' => Carbon::parse('2026-12-01 08:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-12-01 18:00:00', 'UTC'),
        ]);
    }

    private function makeSession(Event $event, string $title, string $start, string $end, ?int $capacity = null): EventSession
    {
        return EventSession::factory()->create([
            'event_id' => $event->id,
            'title' => $title,
            'starts_at' => Carbon::parse('2026-12-01 '.$start, 'UTC'),
            'ends_at' => Carbon::parse('2026-12-01 '.$end, 'UTC'),
            'capacity' => $capacity,
        ]);
    }
}
