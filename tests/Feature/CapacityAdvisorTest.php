<?php

namespace Tests\Feature;

use App\Constants\AppConstant;
use App\Constants\RoleConstant;
use App\Constants\UiConstant;
use App\Enums\EventStatus;
use App\Livewire\Events\CreateEventForm;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\CapacityAdvisorService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CapacityAdvisorTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_show_history_suggests_a_larger_listing(): void
    {
        $category = EventCategory::factory()->create();
        $this->finishedEvent($category->id, registered: 10, checkedIn: 5);
        $this->finishedEvent($category->id, registered: 10, checkedIn: 5);

        $advice = app(CapacityAdvisorService::class)->advise($category->id, 10);

        $this->assertSame(0.5, $advice->noShowRate);
        $this->assertSame($advice->suggestedCapacity * 2, $advice->overbookCapacity);
        $this->assertStringContainsString('50%', $advice->reason);
        $this->assertStringContainsString((string) $advice->overbookCapacity, $advice->reason);
    }

    public function test_missing_check_in_history_says_so(): void
    {
        $category = EventCategory::factory()->create();

        $advice = app(CapacityAdvisorService::class)->advise($category->id, 10);

        $this->assertNull($advice->noShowRate);
        $this->assertSame($advice->suggestedCapacity, $advice->overbookCapacity);
        $this->assertStringContainsString('Check-in history is not available yet', $advice->reason);
    }

    public function test_the_create_form_shows_the_overbooking_suggestion(): void
    {
        $category = EventCategory::factory()->create();
        $this->finishedEvent($category->id, registered: 10, checkedIn: 5);
        $this->finishedEvent($category->id, registered: 10, checkedIn: 5);
        $this->seed(RolesAndPermissionsSeeder::class);
        $organizer = User::factory()->create();
        $organizer->assignRole(RoleConstant::ROLE_ORGANIZER);
        $advice = app(CapacityAdvisorService::class)->advise($category->id, AppConstant::DEFAULT_EVENT_CAPACITY);

        Livewire::actingAs($organizer)
            ->test(CreateEventForm::class)
            ->set('event_category_id', (string) $category->id)
            ->set('step', UiConstant::WIZARD_STEP_SCHEDULE)
            ->assertSee('No-show rate: 50%')
            ->assertSee('Overbooking suggestion: '.$advice->overbookCapacity)
            ->call('applySuggestedCapacity', $advice->overbookCapacity)
            ->assertSet('capacity', $advice->overbookCapacity);
    }

    private function finishedEvent(int $categoryId, int $registered, int $checkedIn): void
    {
        $event = Event::factory()->create([
            'event_category_id' => $categoryId,
            'status' => EventStatus::Completed,
            'capacity' => $registered,
            'start_at' => Carbon::now('UTC')->subDays(3),
            'end_at' => Carbon::now('UTC')->subDay(),
        ]);

        for ($index = 0; $index < $registered; $index++) {
            $registration = EventRegistration::factory()->create([
                'event_id' => $event->id,
                'user_id' => User::factory(),
            ]);

            if ($index < $checkedIn) {
                Attendance::query()->create([
                    'registration_id' => $registration->id,
                    'checked_in_at' => Carbon::now('UTC')->subDay(),
                    'qr_code_hash' => hash('sha256', 'check-in-'.$registration->id),
                ]);
            }
        }
    }
}
