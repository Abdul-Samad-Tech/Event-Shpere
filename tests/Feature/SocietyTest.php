<?php

namespace Tests\Feature;

use App\Constants\DashboardConstant;
use App\Constants\RecommendationConstant;
use App\Constants\SocietyConstant;
use App\Enums\EventStatus;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Livewire\Events\CreateEventForm;
use App\Livewire\Societies\SocietyProfile;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Society;
use App\Models\User;
use App\Notifications\SocietyEventApprovedNotification;
use App\Services\RecommendationService;
use App\Services\SocietyFollowService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class SocietyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_profile_lists_about_upcoming_past_and_the_follower_count(): void
    {
        $society = Society::factory()->create([
            'name' => 'Computing Society',
            'slug' => 'computing-society',
            'description' => 'Labs, talks, and build nights.',
        ]);
        Event::factory()->approved()->create([
            'title' => 'Friday lab',
            'society_id' => $society->id,
            'start_at' => Carbon::now('UTC')->addDay(),
            'end_at' => Carbon::now('UTC')->addDay()->addHours(2),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Last symposium',
            'society_id' => $society->id,
            'start_at' => Carbon::now('UTC')->subDays(3),
            'end_at' => Carbon::now('UTC')->subDays(3)->addHours(2),
        ]);
        $follower = User::factory()->create();
        $society->followers()->attach($follower->id);

        $this->get(route('societies.show', $society))
            ->assertOk()
            ->assertSee('Computing Society')
            ->assertSee('Labs, talks, and build nights.')
            ->assertSee('Friday lab')
            ->assertSee('Last symposium')
            ->assertSee(SocietyConstant::LABEL_UPCOMING)
            ->assertSee(SocietyConstant::LABEL_PAST)
            ->assertSee('1');
    }

    public function test_follow_and_unfollow_update_the_pivot(): void
    {
        $user = User::factory()->create();
        $society = Society::factory()->create(['name' => 'Drama Guild']);

        Livewire::actingAs($user)
            ->test(SocietyProfile::class, ['society' => $society])
            ->call('toggleFollow')
            ->assertSee(SocietyConstant::LABEL_FOLLOWING);

        $this->assertTrue($society->followers()->where('users.id', $user->id)->exists());

        Livewire::actingAs($user)
            ->test(SocietyProfile::class, ['society' => $society])
            ->call('toggleFollow');

        $this->assertFalse($society->followers()->where('users.id', $user->id)->exists());
    }

    public function test_the_dashboard_lists_upcoming_events_from_followed_societies(): void
    {
        $user = User::factory()->create();
        $followed = Society::factory()->create(['name' => 'Robotics']);
        $other = Society::factory()->create(['name' => 'Debate']);
        $user->followedSocieties()->attach($followed->id);
        Event::factory()->approved()->create([
            'title' => 'Robot night',
            'society_id' => $followed->id,
            'start_at' => Carbon::now('UTC')->addDays(2),
            'end_at' => Carbon::now('UTC')->addDays(2)->addHours(2),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Motion practice',
            'society_id' => $other->id,
            'start_at' => Carbon::now('UTC')->addDays(2),
            'end_at' => Carbon::now('UTC')->addDays(2)->addHours(2),
        ]);

        $titles = app(SocietyFollowService::class)->upcomingFor($user)->pluck('title')->all();
        $this->assertSame(['Robot night'], $titles);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee(DashboardConstant::LABEL_FROM_SOCIETIES)
            ->assertSee('Robot night');
    }

    public function test_approving_an_event_queues_a_notice_for_followers(): void
    {
        Notification::fake();
        $society = Society::factory()->create(['name' => 'Music Circle']);
        $follower = User::factory()->create();
        $stranger = User::factory()->create();
        $society->followers()->attach($follower->id);
        $event = Event::factory()->create([
            'title' => 'Open mic',
            'society_id' => $society->id,
            'status' => EventStatus::Pending,
        ]);

        $notice = new SocietyEventApprovedNotification($event);
        $this->assertInstanceOf(ShouldQueue::class, $notice);
        $this->assertSame(['database'], $notice->via($follower));

        $event->update(['status' => EventStatus::Approved]);

        Notification::assertSentTo($follower, SocietyEventApprovedNotification::class, function (SocietyEventApprovedNotification $sent) use ($follower): bool {
            $payload = $sent->toArray($follower);

            return $payload['event_title'] === 'Open mic'
                && $payload['message'] === SocietyConstant::approvedMessage('Music Circle', 'Open mic');
        });
        Notification::assertNotSentTo($stranger, SocietyEventApprovedNotification::class);

        $event->update(['title' => 'Open mic night']);

        Notification::assertSentToTimes($follower, SocietyEventApprovedNotification::class, 1);
    }

    public function test_recommendations_prefer_a_followed_society(): void
    {
        $user = User::factory()->create();
        $society = Society::factory()->create(['name' => 'Film Club']);
        $user->followedSocieties()->attach($society->id);
        $later = Carbon::now('UTC')->addDays(10);
        $fromSociety = Event::factory()->approved()->create([
            'title' => 'Night screening',
            'society_id' => $society->id,
            'start_at' => $later,
            'end_at' => $later->copy()->addHours(2),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Campus tour',
            'start_at' => Carbon::now('UTC')->addDay(),
            'end_at' => Carbon::now('UTC')->addDay()->addHour(),
        ]);

        $first = app(RecommendationService::class)->recommendFor($user)->first();

        $this->assertNotNull($first);
        $this->assertSame($fromSociety->id, $first->event->id);
        $this->assertStringContainsString(RecommendationConstant::REASON_SOCIETY, $first->reason);
        $this->assertStringContainsString('Film Club', $first->reason);
    }

    public function test_an_organizer_can_attach_a_society_when_creating_an_event(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $organizer = User::factory()->organizer()->create();
        $category = EventCategory::factory()->create();
        $society = Society::factory()->create(['name' => 'IEEE']);

        Livewire::actingAs($organizer)
            ->test(CreateEventForm::class)
            ->set('title', 'Circuit night')
            ->set('description', 'A hands-on evening for first year builders.')
            ->set('event_category_id', (string) $category->id)
            ->set('society_id', (string) $society->id)
            ->set('venue', 'Lab 2')
            ->set('location', 'Block C, campus')
            ->set('start_at', '2026-12-10T15:00')
            ->set('end_at', '2026-12-10T17:00')
            ->set('capacity', 40)
            ->call('submit');

        $this->assertDatabaseHas('events', [
            'title' => 'Circuit night',
            'society_id' => $society->id,
        ]);
    }

    public function test_an_admin_can_open_the_societies_resource(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->admin()->create();
        Society::factory()->create(['name' => 'Debating Union', 'slug' => 'debating-union']);

        $this->actingAs($admin)
            ->get('/admin/societies')
            ->assertOk()
            ->assertSee('Debating Union');
    }
}
