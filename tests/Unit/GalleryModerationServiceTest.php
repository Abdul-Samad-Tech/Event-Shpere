<?php

namespace Tests\Unit;

use App\Constants\GalleryConstant;
use App\Enums\GalleryModerationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\GalleryModerationService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class GalleryModerationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    public function test_pending_media_is_hidden_from_the_public_gallery(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
        ]);

        $pending = $this->attachImage($event, 'pending.jpg', [
            GalleryConstant::PROPERTY_STATUS => GalleryModerationStatus::Pending->value,
            GalleryConstant::PROPERTY_UPLOADER => 9,
        ]);

        $service = app(GalleryModerationService::class);

        $this->assertCount(0, $service->publicMedia($event));
        $this->assertCount(1, $service->pendingMedia($event));

        $service->approve($organizer, $event, (int) $pending->id);

        $this->assertCount(1, $service->publicMedia($event->fresh()));
        $this->assertCount(0, $service->pendingMedia($event->fresh()));
    }

    public function test_organizer_uploads_without_status_stay_public(): void
    {
        $event = Event::factory()->approved()->create();
        $media = $this->attachImage($event, 'album.jpg');

        $service = app(GalleryModerationService::class);

        $this->assertTrue($service->isPublic($media));
        $this->assertCount(1, $service->publicMedia($event));
    }

    public function test_reject_keeps_photos_out_of_the_public_gallery(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
        ]);
        $media = $this->attachImage($event, 'shot.jpg', [
            GalleryConstant::PROPERTY_STATUS => GalleryModerationStatus::Pending->value,
        ]);

        app(GalleryModerationService::class)->reject($organizer, $event, (int) $media->id);

        $this->assertSame(
            GalleryModerationStatus::Rejected->value,
            $media->fresh()->getCustomProperty(GalleryConstant::PROPERTY_STATUS)
        );
        $this->assertCount(0, app(GalleryModerationService::class)->publicMedia($event->fresh()));
    }

    public function test_only_checked_in_attendees_can_upload_after_the_event_ends(): void
    {
        $attendee = User::factory()->create();
        $stranger = User::factory()->create();
        $ended = Event::factory()->approved()->create([
            'start_at' => Carbon::now('UTC')->subDays(2),
            'end_at' => Carbon::now('UTC')->subDay(),
        ]);
        $live = Event::factory()->approved()->create([
            'start_at' => Carbon::now('UTC')->subHour(),
            'end_at' => Carbon::now('UTC')->addHour(),
        ]);
        $this->attend($attendee, $ended);

        $service = app(GalleryModerationService::class);

        $this->assertTrue($service->canUpload($attendee, $ended));
        $this->assertFalse($service->canUpload($stranger, $ended));
        $this->assertFalse($service->canUpload($attendee, $live));
    }

    public function test_rejecting_a_missing_photo_fails(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(GalleryModerationService::class)->reject($organizer, $event, 999);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function attachImage(Event $event, string $name, array $properties = []): Media
    {
        $relative = Storage::disk('public')->putFileAs(
            'tmp-gallery',
            UploadedFile::fake()->image($name, 640, 480),
            $name
        );

        $media = $event->addMedia(Storage::disk('public')->path($relative))
            ->preservingOriginal()
            ->withCustomProperties($properties)
            ->toMediaCollection(GalleryConstant::COLLECTION);

        return $media;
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
            'checked_in_at' => Carbon::now('UTC')->subDay(),
            'qr_code_hash' => hash('sha256', 'gallery-'.$registration->id),
        ]);
    }
}
