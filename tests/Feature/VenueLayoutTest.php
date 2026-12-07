<?php

namespace Tests\Feature;

use App\Constants\BroadcastConstant;
use App\Constants\RouteConstant;
use App\Constants\VenueConstant;
use App\Livewire\Events\VenueFloorPlan;
use App\Models\Event;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VenueLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_venue_layout_payload_keeps_the_zone_contract(): void
    {
        $event = Event::factory()->approved()->create(['capacity' => 20]);

        $this->get(route(RouteConstant::EVENTS_VENUE_LAYOUT, $event))
            ->assertOk()
            ->assertJsonStructure([
                'rows',
                'cols',
                'filledSeats',
                'capacity',
                'zones' => [
                    ['id', 'label', 'x', 'y', 'width', 'height', 'heat'],
                ],
            ])
            ->assertJsonPath('capacity', 20)
            ->assertJsonPath('filledSeats', 0)
            ->assertJsonPath('zones.0.id', VenueConstant::ZONE_STAGE)
            ->assertJsonPath('zones.1.id', VenueConstant::ZONE_SEATING)
            ->assertJsonPath('zones.2.id', VenueConstant::ZONE_FOYER)
            ->assertJsonPath('zones.1.heat', 0);
    }

    public function test_floor_plan_exposes_the_live_channel_and_flat_fallback(): void
    {
        $event = Event::factory()->approved()->create();

        Livewire::withoutLazyLoading()
            ->test(VenueFloorPlan::class, ['event' => $event])
            ->assertSee(BroadcastConstant::eventChannel((int) $event->id))
            ->assertSee(VenueConstant::LABEL_HALL)
            ->assertSee(VenueConstant::LABEL_FLAT)
            ->assertSee(VenueConstant::LABEL_ORBIT_HINT)
            ->assertSee('hover a zone or seat')
            ->assertSee(VenueConstant::LABEL_SEAT_TAKEN)
            ->assertSee(VenueConstant::LABEL_HEAT);
    }
}
