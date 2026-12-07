<?php

namespace Tests\Feature;

use App\Constants\DemoConstant;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Feedback;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\EssentialDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_fills_the_screens_and_reset_keeps_other_events(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(EssentialDataSeeder::class);

        $kept = Event::factory()->create([
            'slug' => 'kept-real-event',
            'title' => 'Kept Real Event',
        ]);

        $this->seed(DemoSeeder::class);

        $demoEvents = Event::query()->where('slug', 'like', DemoConstant::SLUG_PREFIX.'%');

        $this->assertSame(9, $demoEvents->count());
        $this->assertTrue(
            Event::query()->where('slug', 'like', DemoConstant::SLUG_PREFIX.'%')->whereNotNull('cover_image')->exists()
                || ! function_exists('imagecreatetruecolor'),
        );
        $this->assertGreaterThan(0, Attendance::query()->count());
        $this->assertGreaterThan(0, Feedback::query()->count());
        $this->assertNotNull(User::query()->where('email', 'like', '%'.DemoConstant::EMAIL_DOMAIN)->first());

        $this->artisan(DemoConstant::COMMAND)->assertSuccessful();

        $this->assertNotNull($kept->fresh());
        $this->assertSame(9, Event::query()->where('slug', 'like', DemoConstant::SLUG_PREFIX.'%')->count());
    }

    public function test_demo_reset_refuses_production_without_force(): void
    {
        $this->app['env'] = 'production';

        $this->artisan(DemoConstant::COMMAND)->assertFailed();
    }
}
