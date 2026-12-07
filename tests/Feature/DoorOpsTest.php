<?php

namespace Tests\Feature;

use App\Constants\AnnouncementConstant;
use App\Constants\DoorOpsConstant;
use App\Constants\RouteConstant;
use App\Livewire\Attendance\CheckInList;
use App\Livewire\Attendance\QrScanner;
use App\Livewire\Dashboard\OrganizerDashboard;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\DoorOpsService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class DoorOpsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_snapshot_counts_the_latest_minute_and_each_gate(): void
    {
        $event = Event::factory()->approved()->create([
            'capacity' => 40,
            'start_at' => Carbon::now('UTC')->subHour(),
            'end_at' => Carbon::now('UTC')->addHour(),
        ]);
        $this->attend($event, DoorOpsConstant::GATE_NORTH);

        $snapshot = app(DoorOpsService::class)->snapshot($event);

        $this->assertCount(DoorOpsConstant::WINDOW_MINUTES, $snapshot->counts);
        $this->assertSame(1, $snapshot->counts[array_key_last($snapshot->counts)]);
        $this->assertSame(1, collect($snapshot->gates)->firstWhere('id', DoorOpsConstant::GATE_NORTH)['count']);
        $this->assertSame(0, collect($snapshot->gates)->firstWhere('id', DoorOpsConstant::GATE_MAIN)['count']);
    }

    public function test_snapshot_alerts_when_capacity_or_the_door_rate_is_low(): void
    {
        $full = Event::factory()->approved()->create([
            'capacity' => 10,
            'start_at' => Carbon::now('UTC')->addDay(),
            'end_at' => Carbon::now('UTC')->addDay()->addHour(),
        ]);

        for ($index = 0; $index < 9; $index++) {
            EventRegistration::factory()->create(['event_id' => $full->id]);
        }

        $slow = Event::factory()->approved()->create([
            'capacity' => 20,
            'start_at' => Carbon::now('UTC')->subHour(),
            'end_at' => Carbon::now('UTC')->addHour(),
        ]);
        EventRegistration::factory()->create(['event_id' => $slow->id]);

        $ops = app(DoorOpsService::class);

        $this->assertContains(DoorOpsConstant::ALERT_CAPACITY, $ops->snapshot($full)->alerts);
        $this->assertNotContains(DoorOpsConstant::ALERT_LOW_RATE, $ops->snapshot($full)->alerts);
        $this->assertContains(DoorOpsConstant::ALERT_LOW_RATE, $ops->snapshot($slow)->alerts);
    }

    public function test_dashboard_shows_the_desk_chart_and_announcement_composer(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
            'title' => 'Door Desk Night',
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($organizer)
            ->test(OrganizerDashboard::class)
            ->assertSee(DoorOpsConstant::LABEL_CHART)
            ->assertSee(DoorOpsConstant::LABEL_QUEUE)
            ->assertSee(DoorOpsConstant::LABEL_EXPORT)
            ->assertSee(DoorOpsConstant::LABEL_MAIN)
            ->assertSee(AnnouncementConstant::LABEL_HEADING)
            ->assertSee($event->title);
    }

    public function test_owner_can_download_the_attendance_workbook(): void
    {
        Excel::fake();

        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
            'title' => 'Export Night',
        ]);
        $this->attend($event, DoorOpsConstant::GATE_EAST);

        $this->actingAs($organizer)
            ->get(route(RouteConstant::EVENTS_ATTENDANCE_EXPORT, $event))
            ->assertOk();

        Excel::assertDownloaded(Str::slug($event->title).'-attendance.xlsx');
    }

    public function test_scanner_and_check_in_list_expose_the_desk_controls(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
        ]);

        Livewire::actingAs($organizer)
            ->test(QrScanner::class, ['event' => $event])
            ->assertSee(DoorOpsConstant::LABEL_FLASH_OK)
            ->assertSee(DoorOpsConstant::LABEL_FLASH_BAD)
            ->assertSee(DoorOpsConstant::LABEL_GATE)
            ->assertSee(DoorOpsConstant::LABEL_SYNC_READY);

        Livewire::withoutLazyLoading()
            ->actingAs($organizer)
            ->test(CheckInList::class, ['event' => $event])
            ->assertSee(DoorOpsConstant::LABEL_EXPORT);
    }

    public function test_another_organizer_cannot_export_attendance(): void
    {
        $event = Event::factory()->approved()->create();
        $other = User::factory()->organizer()->create();

        $this->actingAs($other)
            ->get(route(RouteConstant::EVENTS_ATTENDANCE_EXPORT, $event))
            ->assertForbidden();
    }

    private function attend(Event $event, string $gate): void
    {
        $registration = EventRegistration::factory()->create([
            'event_id' => $event->id,
        ]);

        Attendance::query()->create([
            'registration_id' => $registration->id,
            'qr_code_hash' => Str::random(40),
            'checked_in_at' => Carbon::now('UTC'),
            'gate' => $gate,
        ]);
    }
}
