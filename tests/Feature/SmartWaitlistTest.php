<?php

namespace Tests\Feature;

use App\Constants\GestureConstant;
use App\Constants\WaitlistConstant;
use App\Enums\RegistrationStatus;
use App\Jobs\PromoteFromWaitlistJob;
use App\Livewire\Registration\RegisterButton;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\WaitlistOfferNotification;
use App\Services\RegistrationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class SmartWaitlistTest extends TestCase
{
    use RefreshDatabase;

    private RegistrationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        $this->service = app(RegistrationService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_an_open_seat_is_offered_for_fifteen_minutes_then_passed_on(): void
    {
        Notification::fake();
        Queue::fake([PromoteFromWaitlistJob::class]);
        $event = Event::factory()->approved()->create([
            'capacity' => 1,
            'start_at' => Carbon::parse('2026-11-20 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-11-20 12:00:00', 'UTC'),
        ]);
        $holder = User::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();

        $held = $this->service->register($holder, $event);
        $this->advanceMinutes(1);
        $this->service->register($first, $event);
        $this->advanceMinutes(1);
        $this->service->register($second, $event);

        $this->service->cancel($held);
        $offer = EventRegistration::query()->where('user_id', $first->id)->first();

        $this->assertNotNull($offer);
        $this->assertSame($first->id, $offer->user_id);
        $this->assertSame(RegistrationStatus::Offered, $offer->status);
        $this->assertTrue($offer->claim_expires_at?->equalTo(Carbon::now('UTC')->addMinutes(WaitlistConstant::CLAIM_MINUTES)));
        Notification::assertSentTo($first, WaitlistOfferNotification::class);
        Queue::assertPushed(PromoteFromWaitlistJob::class);

        $this->advanceMinutes(WaitlistConstant::CLAIM_MINUTES + 1);
        $this->service->expireDueClaims($event);

        $this->assertSame(RegistrationStatus::Waitlisted, $offer->fresh()->status);
        $next = $event->registrations()->where('user_id', $second->id)->first();
        $this->assertSame(RegistrationStatus::Offered, $next?->status);
    }

    public function test_the_offered_person_can_claim_before_the_window_ends(): void
    {
        Queue::fake([PromoteFromWaitlistJob::class]);
        $event = Event::factory()->approved()->create([
            'capacity' => 1,
            'start_at' => Carbon::parse('2026-11-20 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-11-20 12:00:00', 'UTC'),
        ]);
        $holder = User::factory()->create();
        $waiting = User::factory()->create();
        $held = $this->service->register($holder, $event);
        $this->service->register($waiting, $event);
        $this->service->cancel($held);

        $claimed = $this->service->claimOffer($waiting, $event);

        $this->assertSame(RegistrationStatus::Registered, $claimed->status);
        $this->assertNotNull($claimed->attendance);
        $this->assertGreaterThan(0, $waiting->fresh()->points);

        Livewire::actingAs($waiting)
            ->test(RegisterButton::class, ['event' => $event->fresh()])
            ->assertSee(GestureConstant::LABEL_SUCCESS_REGISTERED);
    }

    public function test_an_expired_claim_is_refused_and_the_countdown_is_visible(): void
    {
        Queue::fake([PromoteFromWaitlistJob::class]);
        $event = Event::factory()->approved()->create([
            'capacity' => 1,
            'start_at' => Carbon::parse('2026-11-20 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-11-20 12:00:00', 'UTC'),
        ]);
        $holder = User::factory()->create();
        $waiting = User::factory()->create();
        $held = $this->service->register($holder, $event);
        $this->service->register($waiting, $event);
        $this->service->cancel($held);

        Livewire::actingAs($waiting)
            ->test(RegisterButton::class, ['event' => $event->fresh()])
            ->assertSee(WaitlistConstant::LABEL_CLAIM_WINDOW)
            ->assertSee(WaitlistConstant::LABEL_CLAIM);

        $this->advanceMinutes(WaitlistConstant::CLAIM_MINUTES + 1);

        try {
            $this->service->claimOffer($waiting, $event);
            $this->fail('An expired offer should not be claimed.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(WaitlistConstant::MESSAGE_EXPIRED, $exception->getMessage());
        }

        $this->assertSame(RegistrationStatus::Waitlisted, $waiting->registrations()->first()?->status);
    }

    public function test_the_promotion_job_passes_an_expired_offer_to_the_next_person(): void
    {
        Notification::fake();
        Queue::fake([PromoteFromWaitlistJob::class]);
        $event = Event::factory()->approved()->create([
            'capacity' => 1,
            'start_at' => Carbon::parse('2026-11-20 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-11-20 12:00:00', 'UTC'),
        ]);
        $held = $this->service->register(User::factory()->create(), $event);
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->service->register($first, $event);
        $this->service->register($second, $event);
        $this->service->cancel($held);
        $this->advanceMinutes(WaitlistConstant::CLAIM_MINUTES + 1);

        (new PromoteFromWaitlistJob($event->fresh(), null))->handle($this->service);

        $this->assertSame(RegistrationStatus::Waitlisted, $first->registrations()->first()?->status);
        $this->assertSame(RegistrationStatus::Offered, $second->registrations()->first()?->status);
    }

    private function advanceMinutes(int $minutes): void
    {
        Carbon::setTestNow(Carbon::now('UTC')->addMinutes($minutes));
    }
}
