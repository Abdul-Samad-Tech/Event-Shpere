<?php

namespace Tests\Feature;

use App\Constants\UiConstant;
use App\Enums\RegistrationStatus;
use App\Livewire\Attendance\QrScanner;
use App\Livewire\Events\CreateEventForm;
use App\Livewire\Events\EditEventForm;
use App\Livewire\Events\EventGallery;
use App\Livewire\Feedback\FeedbackForm;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class A11yLabelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    public function test_create_form_labels_are_wired_to_inputs(): void
    {
        $organizer = User::factory()->organizer()->create();

        Livewire::actingAs($organizer)
            ->test(CreateEventForm::class)
            ->assertSeeHtml('for="create-title"')
            ->assertSeeHtml('id="create-title"')
            ->assertSeeHtml('for="create-category"')
            ->assertSeeHtml('id="create-category"')
            ->assertSeeHtml('for="create-society"')
            ->assertSeeHtml('id="create-society"')
            ->assertSeeHtml('for="create-description"')
            ->assertSeeHtml('id="create-description"')
            ->set('step', UiConstant::WIZARD_STEP_SCHEDULE)
            ->assertSeeHtml('for="create-venue"')
            ->assertSeeHtml('id="create-venue"')
            ->assertSeeHtml('for="create-location"')
            ->assertSeeHtml('id="create-location"')
            ->assertSeeHtml('for="create-start"')
            ->assertSeeHtml('id="create-start"')
            ->assertSeeHtml('for="create-end"')
            ->assertSeeHtml('id="create-end"');
    }

    public function test_edit_form_labels_are_wired_to_inputs(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
        ]);

        Livewire::actingAs($organizer)
            ->test(EditEventForm::class, ['event' => $event])
            ->assertSeeHtml('for="edit-title"')
            ->assertSeeHtml('id="edit-title"')
            ->assertSeeHtml('for="edit-category"')
            ->assertSeeHtml('id="edit-category"')
            ->assertSeeHtml('for="edit-society"')
            ->assertSeeHtml('id="edit-society"')
            ->assertSeeHtml('for="edit-description"')
            ->assertSeeHtml('id="edit-description"')
            ->assertSeeHtml('for="edit-venue"')
            ->assertSeeHtml('id="edit-venue"')
            ->assertSeeHtml('for="edit-location"')
            ->assertSeeHtml('id="edit-location"')
            ->assertSeeHtml('for="edit-start"')
            ->assertSeeHtml('id="edit-start"')
            ->assertSeeHtml('for="edit-end"')
            ->assertSeeHtml('id="edit-end"')
            ->assertSeeHtml('for="edit-capacity"')
            ->assertSeeHtml('id="edit-capacity"');
    }

    public function test_scanner_labels_are_wired_to_inputs(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
        ]);

        Livewire::actingAs($organizer)
            ->test(QrScanner::class, ['event' => $event])
            ->assertSeeHtml('for="scan-gate"')
            ->assertSeeHtml('id="scan-gate"')
            ->assertSeeHtml('for="scan-payload"')
            ->assertSeeHtml('id="scan-payload"');
    }

    public function test_feedback_comment_label_is_wired_to_textarea(): void
    {
        $user = User::factory()->create();
        $event = $this->endedEvent();
        EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::Registered,
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(FeedbackForm::class, ['event' => $event])
            ->call('pickEmoji', 5)
            ->assertSeeHtml('for="feedback-comment"')
            ->assertSeeHtml('id="feedback-comment"');
    }

    public function test_gallery_lightbox_is_a_labelled_dialog_with_focus_trap(): void
    {
        $event = $this->endedEvent();
        $this->attachPublicPhoto($event);

        Livewire::withoutLazyLoading()
            ->test(EventGallery::class, ['event' => $event])
            ->assertSeeHtml('role="dialog"')
            ->assertSeeHtml('aria-modal="true"')
            ->assertSeeHtml('aria-label="Gallery preview"')
            ->assertSeeHtml('@keydown.escape.window')
            ->assertSeeHtml('@keydown.tab.prevent')
            ->assertSeeHtml('end-4 top-4')
            ->assertDontSeeHtml('right-4 top-4');
    }

    private function endedEvent(): Event
    {
        return Event::factory()->approved()->create([
            'start_at' => Carbon::now('UTC')->subDays(2),
            'end_at' => Carbon::now('UTC')->subDay(),
            'capacity' => 40,
        ]);
    }

    private function attachPublicPhoto(Event $event): void
    {
        $relative = Storage::disk('public')->putFileAs(
            'tmp-gallery',
            UploadedFile::fake()->image('campus.jpg', 640, 480),
            'campus.jpg'
        );

        $event->addMedia(Storage::disk('public')->path($relative))
            ->preservingOriginal()
            ->toMediaCollection('gallery');
    }
}
