<?php

namespace Tests\Feature;

use App\Constants\DoorOpsConstant;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\User;
use App\Services\CheckInSyncService;
use App\Services\QrCodeService;
use App\Services\RegistrationService;
use App\Types\OfflineCheckInItem;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CheckInSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-07 08:00:00', 'UTC'));
        Notification::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_only_the_owner_or_an_admin_can_scan(): void
    {
        $owner = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $owner->id,
            'created_by' => $owner->id,
        ]);
        $sync = app(CheckInSyncService::class);

        $this->assertTrue($sync->canScan($owner, $event));
        $this->assertTrue($sync->canScan(User::factory()->admin()->create(), $event));
        $this->assertFalse($sync->canScan(User::factory()->organizer()->create(), $event));
    }

    public function test_roster_lists_registered_guests_and_sync_keeps_the_gate(): void
    {
        $owner = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $owner->id,
            'created_by' => $owner->id,
            'capacity' => 5,
            'start_at' => Carbon::parse('2026-11-20 10:00:00', 'UTC'),
            'end_at' => Carbon::parse('2026-11-20 12:00:00', 'UTC'),
        ]);
        $guest = User::factory()->create(['name' => 'Door Guest']);
        $registration = app(RegistrationService::class)->register($guest, $event);
        app(RegistrationService::class)->register(User::factory()->create(), $event->fresh());
        $event->update(['capacity' => 1]);
        app(RegistrationService::class)->register(User::factory()->create(['name' => 'Still Waiting']), $event->fresh());

        $sync = app(CheckInSyncService::class);
        $names = collect($sync->roster($event)['items'])->pluck('displayName');

        $this->assertTrue($names->contains('Door Guest'));
        $this->assertFalse($names->contains('Still Waiting'));

        $payload = app(QrCodeService::class)->rotatingPayload($registration);
        $item = new OfflineCheckInItem(
            (int) $registration->attendance?->id,
            $payload,
            Carbon::now('UTC')->toIso8601String(),
            DoorOpsConstant::GATE_NORTH,
        );

        $first = $sync->sync($event, $owner, [$item, new OfflineCheckInItem(0, 'not-a-code', Carbon::now('UTC')->toIso8601String())]);
        $again = $sync->sync($event, $owner, [$item]);

        $this->assertSame(1, $first['accepted']);
        $this->assertSame(1, $first['skipped']);
        $this->assertSame(1, $again['accepted']);
        $this->assertSame(DoorOpsConstant::GATE_NORTH, $registration->attendance?->fresh()->gate);
        $this->assertNotNull($registration->attendance?->fresh()->checked_in_at);
    }
}
