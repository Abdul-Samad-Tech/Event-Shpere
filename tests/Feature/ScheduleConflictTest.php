<?php

namespace Tests\Feature;

use App\Constants\ScheduleConflictConstant;
use App\Enums\RegistrationStatus;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Livewire\Registration\RegisterButton;
use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationService;
use App\Services\ScheduleConflictService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduleConflictTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_overlapping_registrations_warn_and_still_save(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        $user = User::factory()->create();
        $held = $this->event('Held workshop', '10:00', '12:00');
        $overlap = $this->event('Overlapping lab', '11:00', '13:00');
        $service = app(RegistrationService::class);

        $service->register($user, $held);
        $saved = $service->register($user, $overlap);

        $this->assertSame(RegistrationStatus::Registered, $saved->status);
        $this->assertSame(['Held workshop'], app(ScheduleConflictService::class)->conflictingEvents($user, $overlap)->pluck('title')->all());

        Livewire::actingAs($user)
            ->test(RegisterButton::class, ['event' => $overlap])
            ->assertSee(ScheduleConflictConstant::message(['Held workshop']), false);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee(ScheduleConflictConstant::message(['Overlapping lab']), false);
    }

    public function test_a_cancelled_registration_and_a_separate_slot_do_not_conflict(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        $user = User::factory()->create();
        $morning = $this->event('Morning talk', '10:00', '12:00');
        $overlap = $this->event('Overlapping lab', '11:00', '13:00');
        $evening = $this->event('Evening social', '18:00', '20:00');
        $service = app(RegistrationService::class);
        $held = $service->register($user, $morning);
        $service->cancel($held);
        $service->register($user, $evening);

        $conflicts = app(ScheduleConflictService::class)->conflictingEvents($user, $overlap);

        $this->assertTrue($conflicts->isEmpty());
    }

    public function test_every_overlapping_registration_is_named(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        $user = User::factory()->create();
        $service = app(RegistrationService::class);
        $service->register($user, $this->event('First talk', '10:00', '12:00'));
        $service->register($user, $this->event('Second talk', '11:30', '13:00'));
        $candidate = $this->event('Both overlap', '11:00', '12:30');

        $titles = app(ScheduleConflictService::class)->conflictingEvents($user, $candidate)->pluck('title')->sort()->values()->all();

        $this->assertSame(['First talk', 'Second talk'], $titles);
    }

    public function test_events_that_only_touch_do_not_conflict(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        $user = User::factory()->create();
        $morning = $this->event('Morning talk', '10:00', '12:00');
        $afternoon = $this->event('Afternoon talk', '12:00', '14:00');
        $service = app(RegistrationService::class);
        $service->register($user, $morning);

        $this->assertTrue(app(ScheduleConflictService::class)->conflictingEvents($user, $afternoon)->isEmpty());
    }

    private function event(string $title, string $start, string $end): Event
    {
        return Event::factory()->approved()->create([
            'title' => $title,
            'start_at' => Carbon::parse('2026-11-20 '.$start, 'UTC'),
            'end_at' => Carbon::parse('2026-11-20 '.$end, 'UTC'),
        ]);
    }
}
