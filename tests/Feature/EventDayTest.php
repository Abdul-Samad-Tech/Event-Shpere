<?php

namespace Tests\Feature;

use App\Constants\DoorOpsConstant;
use App\Constants\EventDayConstant;
use App\Constants\RouteConstant;
use App\Constants\VenueConstant;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventAnnouncement;
use App\Models\EventRegistration;
use App\Models\EventSession;
use App\Models\User;
use App\Services\EventDayService;
use App\Services\RegistrationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class EventDayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-22 10:00:00', 'UTC'));
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_snapshot_includes_pass_live_board_room_and_quietest_gate(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create([
            'title' => 'Campus Relay Day',
            'capacity' => 40,
            'start_at' => Carbon::now('UTC')->subHour(),
            'end_at' => Carbon::now('UTC')->addHours(3),
        ]);
        $registration = app(RegistrationService::class)->register($user, $event);

        EventSession::factory()->create([
            'event_id' => $event->id,
            'title' => 'Opening brief',
            'room' => 'Stage north',
            'starts_at' => Carbon::now('UTC')->subMinutes(20),
            'ends_at' => Carbon::now('UTC')->addMinutes(40),
        ]);
        EventSession::factory()->create([
            'event_id' => $event->id,
            'title' => 'Lab breakout',
            'room' => 'Hall B',
            'starts_at' => Carbon::now('UTC')->addHour(),
            'ends_at' => Carbon::now('UTC')->addHours(2),
        ]);
        EventAnnouncement::query()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'body' => 'Doors open at the east wing.',
        ]);

        $mainGuest = User::factory()->create();
        $northGuest = User::factory()->create();
        $this->checkIn(app(RegistrationService::class)->register($mainGuest, $event), DoorOpsConstant::GATE_MAIN);
        $this->checkIn(app(RegistrationService::class)->register($northGuest, $event), DoorOpsConstant::GATE_MAIN);
        $this->checkIn(
            app(RegistrationService::class)->register(User::factory()->create(), $event),
            DoorOpsConstant::GATE_NORTH,
        );

        $snapshot = app(EventDayService::class)->snapshot($user, $registration->fresh(['event']));

        $this->assertSame($registration->id, $snapshot->registrationId);
        $this->assertSame(EventDayConstant::STATUS_LIVE, $snapshot->status);
        $this->assertSame('Campus Relay Day', $snapshot->eventTitle);
        $this->assertSame('Opening brief', $snapshot->nowTitle);
        $this->assertSame('Lab breakout', $snapshot->nextTitle);
        $this->assertSame('Doors open at the east wing.', $snapshot->announcement);
        $this->assertSame('Stage north', $snapshot->roomLabel);
        $this->assertSame(VenueConstant::ZONE_STAGE, $snapshot->highlightZone);
        $this->assertSame(DoorOpsConstant::GATE_SOUTH, $snapshot->suggestedGateId);
        $this->assertSame(DoorOpsConstant::LABEL_SOUTH, $snapshot->suggestedGateLabel);
        $this->assertNotSame('', $snapshot->suggestedQueueLabel);
        $this->assertSame(route(RouteConstant::DASHBOARD_EVENT_DAY), $snapshot->offlineUrl);
        $this->assertSame(route(RouteConstant::SCHEDULE), $snapshot->scheduleUrl);
        $this->assertSame(route(RouteConstant::SCHEDULE_ICS), $snapshot->scheduleIcsUrl);

        $payload = $this->actingAs($user)->getJson(route(RouteConstant::DASHBOARD_EVENT_DAY));
        $payload->assertOk();
        $payload->assertJsonPath('eventDay.registrationId', $registration->id);
        $payload->assertJsonPath('eventDay.highlightZone', VenueConstant::ZONE_STAGE);
        $payload->assertJsonPath('eventDay.suggestedGateId', DoorOpsConstant::GATE_SOUTH);
    }

    public function test_dashboard_shows_the_event_day_card_within_three_hours(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create([
            'title' => 'Evening Quiz Bowl',
            'start_at' => Carbon::now('UTC')->addHours(2),
            'end_at' => Carbon::now('UTC')->addHours(5),
        ]);
        app(RegistrationService::class)->register($user, $event);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee(EventDayConstant::LABEL_EVENT_DAY)
            ->assertSee('Evening Quiz Bowl')
            ->assertSee(EventDayConstant::LABEL_PASS)
            ->assertSee(EventDayConstant::LABEL_QUEUE)
            ->assertSee(EventDayConstant::LABEL_STARTING_SOON);
    }

    public function test_events_outside_the_window_do_not_get_an_event_day_card(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create([
            'title' => 'Next week symposium',
            'start_at' => Carbon::now('UTC')->addDays(4),
            'end_at' => Carbon::now('UTC')->addDays(4)->addHours(2),
        ]);
        app(RegistrationService::class)->register($user, $event);

        $this->assertNull(app(EventDayService::class)->forUser($user));

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertDontSee(EventDayConstant::LABEL_EVENT_DAY)
            ->assertSee('Next week symposium');
    }

    private function checkIn(EventRegistration $registration, string $gate): void
    {
        Attendance::query()->updateOrCreate(
            ['registration_id' => $registration->id],
            [
                'checked_in_at' => Carbon::now('UTC'),
                'gate' => $gate,
                'qr_code_hash' => 'hash-'.$registration->id,
            ],
        );
    }
}
