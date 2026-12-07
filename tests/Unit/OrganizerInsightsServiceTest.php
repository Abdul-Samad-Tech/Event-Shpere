<?php

namespace Tests\Unit;

use App\Constants\DashboardConstant;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Feedback;
use App\Models\User;
use App\Services\OrganizerInsightsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerInsightsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_kpis_report_fill_check_in_sentiment_and_unopened_reminder(): void
    {
        $event = Event::factory()->approved()->create(['capacity' => 10]);
        $opened = EventRegistration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::Registered,
            'pass_opened_at' => Carbon::now('UTC'),
            'registered_at' => Carbon::now('UTC')->subDay(),
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'status' => RegistrationStatus::Registered,
            'pass_opened_at' => null,
            'registered_at' => Carbon::now('UTC')->subDay(),
        ]);
        Attendance::query()->create([
            'registration_id' => $opened->id,
            'checked_in_at' => Carbon::now('UTC'),
            'qr_code_hash' => hash('sha256', 'kpi-'.$opened->id),
        ]);
        Feedback::query()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'comment' => 'Excellent',
        ]);

        $kpis = app(OrganizerInsightsService::class)->kpis($event);

        $this->assertSame(DashboardConstant::percentLabel(0.2), $kpis->fillRateLabel);
        $this->assertSame(DashboardConstant::percentLabel(0.5), $kpis->checkInRateLabel);
        $this->assertSame(1, $kpis->sentimentResponses);
        $this->assertTrue(collect($kpis->suggestions)->contains(
            fn (array $row): bool => $row['action'] === 'remindUnopenedPasses'
        ));
        $this->assertSame(1, app(OrganizerInsightsService::class)->unopenedPassCount($event));
    }

    public function test_mark_pass_opened_is_idempotent(): void
    {
        $registration = EventRegistration::factory()->create([
            'pass_opened_at' => null,
        ]);
        $service = app(OrganizerInsightsService::class);

        $service->markPassOpened($registration);
        $first = $registration->fresh()->pass_opened_at;
        $service->markPassOpened($registration->fresh());

        $this->assertNotNull($first);
        $this->assertTrue($first->equalTo($registration->fresh()->pass_opened_at));
    }
}
