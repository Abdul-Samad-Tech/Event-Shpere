<?php

namespace Tests\Feature;

use App\Constants\DashboardConstant;
use App\Constants\GamificationConstant;
use App\Constants\OnboardingConstant;
use App\Constants\RecommendationConstant;
use App\Constants\RouteConstant;
use App\Enums\BadgeType;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Livewire\Onboarding\ParticipantOnboarding;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\RecommendationService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_participant_can_skip_onboarding(): void
    {
        $user = User::factory()->needsOnboarding()->create(['name' => 'Amina Khan']);

        $this->actingAs($user)
            ->get(route(RouteConstant::DASHBOARD))
            ->assertRedirect(route(RouteConstant::ONBOARDING));

        Livewire::actingAs($user)
            ->test(ParticipantOnboarding::class)
            ->assertSee(OnboardingConstant::LABEL_INTERESTS)
            ->assertSee(OnboardingConstant::LABEL_SKIP)
            ->call('skip')
            ->assertRedirect(route(RouteConstant::DASHBOARD_PARTICIPANT));

        $user->refresh();

        $this->assertNotNull($user->onboarded_at);
        $this->assertSame([], $user->interest_category_ids);
        $this->assertNull($user->preferred_bucket);
    }

    public function test_finishing_the_three_steps_stores_interests_and_a_time(): void
    {
        $workshops = EventCategory::factory()->create(['name' => 'Workshops']);
        $user = User::factory()->needsOnboarding()->create();

        Livewire::actingAs($user)
            ->test(ParticipantOnboarding::class)
            ->set('categoryIds', [$workshops->id])
            ->call('next')
            ->assertSet('step', OnboardingConstant::STEP_TIME)
            ->set('bucket', RecommendationConstant::BUCKET_EVENING)
            ->call('next')
            ->assertSet('step', OnboardingConstant::STEP_CONFIRM)
            ->assertSee('Workshops')
            ->assertSee(RecommendationConstant::BUCKET_LABELS[RecommendationConstant::BUCKET_EVENING])
            ->call('finish')
            ->assertRedirect(route(RouteConstant::DASHBOARD_PARTICIPANT));

        $user->refresh();

        $this->assertSame([$workshops->id], array_map('intval', $user->interest_category_ids ?? []));
        $this->assertSame(RecommendationConstant::BUCKET_EVENING, $user->preferred_bucket);
        $this->assertNotNull($user->onboarded_at);
    }

    public function test_going_back_returns_to_the_interest_step(): void
    {
        $user = User::factory()->needsOnboarding()->create();

        Livewire::actingAs($user)
            ->test(ParticipantOnboarding::class)
            ->call('next')
            ->call('back')
            ->assertSet('step', OnboardingConstant::STEP_INTERESTS);
    }

    public function test_recommendations_use_saved_interests_without_history(): void
    {
        $workshops = EventCategory::factory()->create(['name' => 'Workshops']);
        $sports = EventCategory::factory()->create(['name' => 'Sports']);
        $user = User::factory()->create([
            'interest_category_ids' => [$workshops->id],
        ]);
        $match = Event::factory()->approved()->create([
            'title' => 'Clay lab',
            'event_category_id' => $workshops->id,
            'start_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(18, 0)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(20, 0)->utc(),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Night match',
            'event_category_id' => $sports->id,
            'start_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(18, 0)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(20, 0)->utc(),
        ]);

        $first = app(RecommendationService::class)->recommendFor($user)->first();

        $this->assertNotNull($first);
        $this->assertSame($match->id, $first->event->id);
        $this->assertStringContainsString(RecommendationConstant::REASON_INTEREST, $first->reason);
        $this->assertStringContainsString('Workshops', $first->reason);
    }

    public function test_a_saved_time_is_used_when_there_is_no_attendance_history(): void
    {
        $user = User::factory()->create([
            'preferred_bucket' => RecommendationConstant::BUCKET_EVENING,
        ]);
        $evening = Event::factory()->approved()->create([
            'title' => 'Evening studio',
            'start_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(18, 30)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(20, 30)->utc(),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Morning briefing',
            'start_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(9, 0)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(11, 0)->utc(),
        ]);

        $first = app(RecommendationService::class)->recommendFor($user)->first();

        $this->assertNotNull($first);
        $this->assertSame($evening->id, $first->event->id);
        $this->assertStringContainsString('the time you picked', $first->reason);
    }

    public function test_registration_history_time_wins_over_a_saved_bucket(): void
    {
        $category = EventCategory::factory()->create(['name' => 'Workshops']);
        $user = User::factory()->create([
            'preferred_bucket' => RecommendationConstant::BUCKET_MORNING,
        ]);
        $past = Event::factory()->approved()->create([
            'event_category_id' => $category->id,
            'start_at' => Carbon::now('Asia/Karachi')->subDays(40)->setTime(18, 30)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->subDays(40)->setTime(20, 30)->utc(),
        ]);
        EventRegistration::factory()->create([
            'event_id' => $past->id,
            'user_id' => $user->id,
        ]);
        $evening = Event::factory()->approved()->create([
            'title' => 'Evening studio',
            'event_category_id' => $category->id,
            'start_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(18, 30)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(20, 30)->utc(),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Morning briefing',
            'event_category_id' => $category->id,
            'start_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(9, 0)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->addDays(5)->setTime(11, 0)->utc(),
        ]);

        $first = app(RecommendationService::class)->recommendFor($user)->first();

        $this->assertNotNull($first);
        $this->assertSame($evening->id, $first->event->id);
        $this->assertStringContainsString('Workshops', $first->reason);
        $this->assertStringContainsString(RecommendationConstant::BUCKET_EVENING, $first->reason);
    }

    public function test_organizers_are_not_sent_through_onboarding(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->needsOnboarding()->organizer()->create();

        $this->actingAs($user)
            ->get(route(RouteConstant::DASHBOARD))
            ->assertRedirect(route(RouteConstant::DASHBOARD_ORGANIZER));
    }

    public function test_the_dashboard_greets_the_participant_and_shows_the_next_pass(): void
    {
        $user = User::factory()->create([
            'name' => 'Amina Khan',
            'points' => 80,
        ]);
        $soon = Event::factory()->approved()->create([
            'title' => 'Soonest studio',
            'start_at' => Carbon::now('UTC')->addDays(2),
            'end_at' => Carbon::now('UTC')->addDays(2)->addHours(2),
        ]);
        $later = Event::factory()->approved()->create([
            'title' => 'Later hall',
            'start_at' => Carbon::now('UTC')->addDays(9),
            'end_at' => Carbon::now('UTC')->addDays(9)->addHours(2),
        ]);
        EventRegistration::factory()->create([
            'user_id' => $user->id,
            'event_id' => $later->id,
        ]);
        EventRegistration::factory()->create([
            'user_id' => $user->id,
            'event_id' => $soon->id,
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee('Hello, Amina')
            ->assertSee(DashboardConstant::LABEL_NEXT_EVENT)
            ->assertSee('Soonest studio')
            ->assertSee(GamificationConstant::LEVEL_NAMES[2])
            ->assertSee('aria-valuenow="30"', false);
    }

    public function test_a_new_badge_is_celebrated_once(): void
    {
        $user = User::factory()->create();
        $badge = UserBadge::query()->create([
            'user_id' => $user->id,
            'badge_type' => BadgeType::BronzeAttendee,
            'awarded_at' => Carbon::now('UTC'),
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee(DashboardConstant::LABEL_BADGE_UNLOCKED)
            ->assertSee($badge->badge_type->label())
            ->call('dismissBadge', $badge->id)
            ->assertDontSee(DashboardConstant::LABEL_BADGE_UNLOCKED);

        $this->assertNotNull($badge->fresh()?->celebrated_at);
    }
}
