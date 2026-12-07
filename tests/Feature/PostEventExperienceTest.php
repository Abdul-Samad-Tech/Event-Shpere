<?php

namespace Tests\Feature;

use App\Constants\FeedbackConstant;
use App\Constants\GalleryConstant;
use App\Constants\RecapConstant;
use App\Constants\RouteConstant;
use App\Constants\ShareConstant;
use App\Enums\GalleryModerationStatus;
use App\Enums\RegistrationStatus;
use App\Livewire\Events\EventGallery;
use App\Livewire\Events\EventRecapCard;
use App\Livewire\Feedback\FeedbackForm;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Models\UserBadge;
use App\Enums\BadgeType;
use App\Services\EventRecapService;
use App\Services\GalleryModerationService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PostEventExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    public function test_ended_event_recap_image_lists_attendance_stats(): void
    {
        $user = User::factory()->create(['points' => 80, 'name' => 'Recap Riley']);
        UserBadge::query()->create([
            'user_id' => $user->id,
            'badge_type' => BadgeType::BronzeAttendee,
            'awarded_at' => Carbon::now('UTC'),
        ]);
        $event = $this->endedEvent();
        $this->attend($user, $event);

        $snapshot = app(EventRecapService::class)->snapshot($user, $event);

        $this->assertSame(1, $snapshot->eventsAttended);
        $this->assertSame(80, $snapshot->points);
        $this->assertSame(1, $snapshot->badges);
        $this->assertNotSame('', $snapshot->hoursLabel);

        $response = $this->actingAs($user)->get(route(RouteConstant::EVENTS_RECAP_IMAGE, $event));
        $response->assertOk();
        $response->assertHeader('Content-Type', ShareConstant::IMAGE_TYPE);
        $size = getimagesizefromstring($response->streamedContent());
        $this->assertIsArray($size);
        $this->assertSame(ShareConstant::WIDTH, $size[0]);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(EventRecapCard::class, ['event' => $event])
            ->assertSee(RecapConstant::LABEL_TITLE)
            ->assertSee('Recap Riley')
            ->assertSee(RecapConstant::LABEL_DOWNLOAD);
    }

    public function test_emoji_feedback_expands_and_submits_after_the_event_ends(): void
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
            ->assertSee(FeedbackConstant::LABEL_PROMPT)
            ->assertDontSee(FeedbackConstant::LABEL_EXPAND)
            ->call('pickEmoji', 5)
            ->assertSet('rating', 5)
            ->assertSet('expanded', true)
            ->assertSee(FeedbackConstant::LABEL_EXPAND)
            ->set('comment', 'Great night')
            ->call('submit')
            ->assertSet('alreadySubmitted', true);

        $this->assertDatabaseHas('feedback', [
            'event_id' => $event->id,
            'user_id' => $user->id,
            'rating' => 5,
        ]);
    }

    public function test_attendee_photos_need_organizer_approval_before_the_gallery(): void
    {
        $organizer = User::factory()->organizer()->create();
        $attendee = User::factory()->create();
        $event = $this->endedEvent(['organizer_id' => $organizer->id, 'created_by' => $organizer->id]);
        $this->attend($attendee, $event);

        $file = UploadedFile::fake()->image('campus.jpg', 800, 600);

        Livewire::withoutLazyLoading()
            ->actingAs($attendee)
            ->test(EventGallery::class, ['event' => $event])
            ->set('photo', $file)
            ->assertSee(GalleryConstant::FLASH_UPLOADED);

        $pending = app(GalleryModerationService::class)->pendingMedia($event->fresh());
        $this->assertCount(1, $pending);
        $this->assertSame(
            GalleryModerationStatus::Pending->value,
            $pending->first()?->getCustomProperty(GalleryConstant::PROPERTY_STATUS)
        );
        $this->assertCount(0, app(GalleryModerationService::class)->publicMedia($event->fresh()));

        Livewire::withoutLazyLoading()
            ->actingAs($organizer)
            ->test(EventGallery::class, ['event' => $event->fresh()])
            ->assertSee(GalleryConstant::LABEL_MODERATION)
            ->call('approve', $pending->first()->id)
            ->assertSee(GalleryConstant::FLASH_APPROVED);

        $this->assertCount(1, app(GalleryModerationService::class)->publicMedia($event->fresh()));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function endedEvent(array $overrides = []): Event
    {
        return Event::factory()->approved()->create(array_merge([
            'title' => 'Wrapped Symposium',
            'start_at' => Carbon::now('UTC')->subDays(2),
            'end_at' => Carbon::now('UTC')->subDay(),
            'capacity' => 40,
        ], $overrides));
    }

    private function attend(User $user, Event $event): EventRegistration
    {
        $registration = EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::Registered,
        ]);

        Attendance::query()->create([
            'registration_id' => $registration->id,
            'checked_in_at' => Carbon::now('UTC')->subDays(2),
            'qr_code_hash' => hash('sha256', 'recap-'.$registration->id),
        ]);

        return $registration;
    }
}
