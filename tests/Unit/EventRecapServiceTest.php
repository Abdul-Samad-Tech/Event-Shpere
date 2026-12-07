<?php

namespace Tests\Unit;

use App\Constants\PulseConstant;
use App\Enums\BadgeType;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\EventRecapService;
use App\Services\EventScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRecapServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_sums_checked_in_hours_and_badges(): void
    {
        $user = User::factory()->create(['points' => 120]);
        UserBadge::query()->create([
            'user_id' => $user->id,
            'badge_type' => BadgeType::BronzeAttendee,
            'awarded_at' => Carbon::now('UTC'),
        ]);

        $first = Event::factory()->approved()->create([
            'start_at' => Carbon::now('UTC')->subDays(3),
            'end_at' => Carbon::now('UTC')->subDays(3)->addHours(2),
        ]);
        $second = Event::factory()->approved()->create([
            'title' => 'Focus Night',
            'start_at' => Carbon::now('UTC')->subDay(),
            'end_at' => Carbon::now('UTC')->subDay()->addHours(3),
        ]);

        $this->attend($user, $first);
        $this->attend($user, $second);

        $snapshot = app(EventRecapService::class)->snapshot($user, $second);

        $this->assertSame(2, $snapshot->eventsAttended);
        $this->assertSame(5.0, $snapshot->hours);
        $this->assertSame('5h', $snapshot->hoursLabel);
        $this->assertSame(120, $snapshot->points);
        $this->assertSame(1, $snapshot->badges);
        $this->assertSame('Focus Night', $snapshot->eventTitle);
    }

    public function test_eligibility_requires_an_ended_checked_in_event(): void
    {
        $user = User::factory()->create();
        $live = Event::factory()->approved()->create([
            'start_at' => Carbon::now('UTC')->subHour(),
            'end_at' => Carbon::now('UTC')->addHour(),
        ]);
        $ended = Event::factory()->approved()->create([
            'start_at' => Carbon::now('UTC')->subDays(2),
            'end_at' => Carbon::now('UTC')->subDay(),
        ]);
        $this->attend($user, $ended);

        $service = app(EventRecapService::class);

        $this->assertFalse($service->eligible($user, $live));
        $this->assertTrue($service->eligible($user, $ended));
        $this->assertSame(PulseConstant::STATUS_ENDED, app(EventScheduleService::class)->status($ended));
    }

    private function attend(User $user, Event $event): void
    {
        $registration = EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::Registered,
        ]);

        Attendance::query()->create([
            'registration_id' => $registration->id,
            'checked_in_at' => $event->start_at,
            'qr_code_hash' => hash('sha256', 'unit-'.$registration->id),
        ]);
    }
}
