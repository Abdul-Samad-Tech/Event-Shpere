<?php

namespace Tests\Unit;

use App\Constants\RecapConstant;
use App\Constants\ShareConstant;
use App\Models\Event;
use App\Models\User;
use App\Services\ShareImageService;
use App\Types\EventRecapSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShareImageServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_event_share_image_is_cached_on_the_public_disk(): void
    {
        $event = Event::factory()->approved()->create([
            'title' => 'Harbor Lights',
            'venue' => 'Quad',
        ]);

        $path = app(ShareImageService::class)->absolutePath($event);

        $this->assertFileExists($path);
        $size = getimagesize($path);
        $this->assertSame(ShareConstant::WIDTH, $size[0] ?? null);
        $this->assertSame(ShareConstant::HEIGHT, $size[1] ?? null);
    }

    public function test_recap_image_is_written_for_an_attendee_snapshot(): void
    {
        $user = User::factory()->create(['name' => 'Amina']);
        $event = Event::factory()->approved()->create(['title' => 'Studio Night']);
        $recap = new EventRecapSnapshot(
            name: 'Amina',
            eventTitle: 'Studio Night',
            eventsAttended: 3,
            hours: 6.5,
            hoursLabel: RecapConstant::hoursLabel(6.5),
            points: 140,
            badges: 2,
            imageUrl: 'https://example.test/recap.png',
        );

        $path = app(ShareImageService::class)->recapAbsolutePath($user, $event, $recap);

        $this->assertFileExists($path);
        $size = getimagesize($path);
        $this->assertSame(ShareConstant::WIDTH, $size[0] ?? null);
        $this->assertSame(ShareConstant::HEIGHT, $size[1] ?? null);
        $this->assertTrue(Storage::disk('public')->exists(
            RecapConstant::DIRECTORY.'/'.basename($path)
        ));
    }
}
