<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Jobs\PromoteFromWaitlistJob;
use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Tests\TestCase;

class RegistrationServiceTest extends TestCase
{
    use RefreshDatabase;

    private RegistrationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        Notification::fake();
        Queue::fake([PromoteFromWaitlistJob::class]);
        $this->service = app(RegistrationService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_an_open_seat_is_held_and_the_count_drops(): void
    {
        $event = $this->event(2);
        $user = User::factory()->create();

        $registration = $this->service->register($user, $event);

        $this->assertSame(RegistrationStatus::Registered, $registration->status);
        $this->assertNotNull($registration->attendance);
        $this->assertSame(1, $this->service->seatsRemaining($event));
    }

    public function test_a_full_event_waitlists_the_next_person(): void
    {
        $event = $this->event(1);
        $this->service->register(User::factory()->create(), $event);

        $waiting = $this->service->register(User::factory()->create(), $event);

        $this->assertSame(RegistrationStatus::Waitlisted, $waiting->status);
        $this->assertSame(0, $this->service->seatsRemaining($event));
    }

    public function test_a_second_registration_is_refused_until_the_first_is_cancelled(): void
    {
        $event = $this->event(2);
        $user = User::factory()->create();
        $held = $this->service->register($user, $event);

        try {
            $this->service->register($user, $event);
            $this->fail('A second active registration should be refused.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('You are already registered or waitlisted for this event.', $exception->getMessage());
        }

        $this->service->cancel($held);
        $again = $this->service->register($user, $event);

        $this->assertSame(RegistrationStatus::Registered, $again->status);
    }

    public function test_cancelling_a_held_seat_offers_the_next_person_waiting(): void
    {
        $event = $this->event(1);
        $held = $this->service->register(User::factory()->create(), $event);
        $waiting = $this->service->register(User::factory()->create(), $event);

        $this->service->cancel($held);

        $this->assertSame(RegistrationStatus::Offered, $waiting->fresh()->status);
        $this->assertNotNull($waiting->fresh()->claim_expires_at);
    }

    private function event(int $capacity): Event
    {
        return Event::factory()->approved()->create([
            'capacity' => $capacity,
            'start_at' => Carbon::parse('2026-11-20 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-11-20 12:00:00', 'UTC'),
        ]);
    }
}
