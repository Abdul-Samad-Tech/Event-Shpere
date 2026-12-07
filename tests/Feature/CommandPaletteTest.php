<?php

namespace Tests\Feature;

use App\Constants\CommandPaletteConstant;
use App\Constants\HomeConstant;
use App\Constants\RouteConstant;
use App\Livewire\CommandPalette;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CommandPaletteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guest_palette_lists_pages_and_hides_account_actions(): void
    {
        Livewire::test(CommandPalette::class)
            ->assertSee(HomeConstant::LABEL_SIGN_IN)
            ->assertSee(CommandPaletteConstant::LABEL_REGISTER)
            ->assertDontSee(CommandPaletteConstant::LABEL_CREATE_EVENT)
            ->assertDontSee(CommandPaletteConstant::LABEL_MY_TICKETS);
    }

    public function test_organizer_palette_includes_create_event_and_my_tickets(): void
    {
        $organizer = User::factory()->organizer()->create();

        Livewire::actingAs($organizer)
            ->test(CommandPalette::class)
            ->assertSee(CommandPaletteConstant::LABEL_CREATE_EVENT)
            ->assertSee(CommandPaletteConstant::LABEL_MY_TICKETS);
    }

    public function test_participant_palette_includes_my_tickets_only(): void
    {
        $participant = User::factory()->participant()->create();

        Livewire::actingAs($participant)
            ->test(CommandPalette::class)
            ->assertSee(CommandPaletteConstant::LABEL_MY_TICKETS)
            ->assertDontSee(CommandPaletteConstant::LABEL_CREATE_EVENT);
    }

    public function test_search_returns_approved_events_and_skips_pending_ones(): void
    {
        Event::factory()->approved()->create(['title' => 'Visible Robotics Fair']);
        Event::factory()->pending()->create(['title' => 'Hidden Robotics Draft']);

        Livewire::test(CommandPalette::class)
            ->set('query', 'Robotics')
            ->assertSee('Visible Robotics Fair')
            ->assertDontSee('Hidden Robotics Draft');
    }

    public function test_events_page_exposes_the_search_shortcut(): void
    {
        $this->get(route(RouteConstant::EVENTS_INDEX))
            ->assertOk()
            ->assertSee(CommandPaletteConstant::LABEL_OPEN)
            ->assertSee(CommandPaletteConstant::LABEL_SHORTCUT);
    }
}
