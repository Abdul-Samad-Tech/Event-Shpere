<?php

namespace Tests\Feature;

use App\Constants\CapacityAdvisorConstant;
use App\Constants\DashboardConstant;
use App\Jobs\SendEventReminderJob;
use App\Livewire\Dashboard\OrganizerDashboard;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Feedback;
use App\Models\User;
use App\Services\GamificationService;
use App\Services\OrganizerInsightsService;
use App\Services\RegistrationService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardBentoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_streak_counts_consecutive_utc_check_in_days(): void
    {
        $user = User::factory()->create();
        $this->checkInOn($user, Carbon::now('UTC'));
        $this->checkInOn($user, Carbon::now('UTC')->subDay());
        $this->checkInOn($user, Carbon::now('UTC')->subDays(2));

        $streak = app(GamificationService::class)->streakFor($user);

        $this->assertSame(3, $streak->days);
        $this->assertSame(DashboardConstant::streakDays(3), $streak->label);
    }

    public function test_participant_dashboard_shows_hero_streak_quests_and_certificates(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->approved()->create([
            'title' => 'Bento Hero Night',
            'start_at' => Carbon::now('UTC')->addDays(2),
            'end_at' => Carbon::now('UTC')->addDays(2)->addHours(3),
        ]);
        $registration = app(RegistrationService::class)->register($user, $event);
        Certificate::query()->create([
            'registration_id' => $registration->id,
            'file_path' => 'certificates/demo.pdf',
            'issued_at' => Carbon::now('UTC'),
            'verification_code' => 'BENTO-CERT-1',
        ]);
        $this->checkInOn($user, Carbon::now('UTC'));

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee(DashboardConstant::LABEL_NEXT_EVENT)
            ->assertSee('Bento Hero Night')
            ->assertSee(DashboardConstant::LABEL_STREAK)
            ->assertSee(DashboardConstant::streakDays(1))
            ->assertSee(DashboardConstant::LABEL_QUESTS)
            ->assertSee(DashboardConstant::LABEL_CERTIFICATES)
            ->assertSee(DashboardConstant::LABEL_RECOMMENDED);
    }

    public function test_organizer_kpis_include_unopened_pass_reminder(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
            'capacity' => 10,
            'title' => 'Insight Hall',
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'pass_opened_at' => null,
            'registered_at' => Carbon::now('UTC')->subDay(),
        ]);
        Feedback::query()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'comment' => 'Great night',
        ]);

        $kpis = app(OrganizerInsightsService::class)->kpis($event);

        $this->assertSame(DashboardConstant::percentLabel(0.1), $kpis->fillRateLabel);
        $this->assertSame(0, (int) round($kpis->checkInRate * 100));
        $this->assertNotEmpty($kpis->sentimentLabel);
        $this->assertTrue(collect($kpis->suggestions)->contains(
            fn (array $row): bool => $row['action'] === 'remindUnopenedPasses'
        ));
    }

    public function test_organizer_dashboard_shows_kpis_and_queues_pass_reminders(): void
    {
        Bus::fake();

        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
            'capacity' => 20,
            'title' => 'Ops Bento Night',
            'start_at' => Carbon::now('UTC')->addDay(),
            'end_at' => Carbon::now('UTC')->addDay()->addHours(2),
        ]);
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'pass_opened_at' => null,
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($organizer)
            ->test(OrganizerDashboard::class)
            ->assertSee(DashboardConstant::LABEL_KPI_VELOCITY)
            ->assertSee(DashboardConstant::LABEL_KPI_FILL)
            ->assertSee(DashboardConstant::LABEL_KPI_CHECKIN)
            ->assertSee(DashboardConstant::LABEL_KPI_SENTIMENT)
            ->assertSee(CapacityAdvisorConstant::LABEL_INSIGHTS)
            ->assertSee(DashboardConstant::LABEL_REMIND_UNOPENED)
            ->call('remindUnopenedPasses')
            ->assertSee(DashboardConstant::LABEL_REMIND_SENT);

        Bus::assertDispatched(SendEventReminderJob::class, function (SendEventReminderJob $job) use ($event): bool {
            return (int) $job->event->id === (int) $event->id && $job->onlyUnopenedPass === true;
        });
    }

    private function checkInOn(User $user, Carbon $at): void
    {
        $event = Event::factory()->approved()->create([
            'start_at' => $at->copy()->subHour(),
            'end_at' => $at->copy()->addHour(),
        ]);
        $registration = EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);

        Attendance::query()->create([
            'registration_id' => $registration->id,
            'checked_in_at' => $at,
            'qr_code_hash' => hash('sha256', 'streak-'.$registration->id.'-'.$at->timestamp),
        ]);
    }
}
