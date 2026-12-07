<?php

namespace Tests\Feature;

use App\Constants\RecommendationConstant;
use App\Enums\RegistrationStatus;
use App\Livewire\Dashboard\ParticipantDashboard;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\RecommendationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommendations_prefer_the_usual_time_of_day_and_explain_why(): void
    {
        $category = EventCategory::factory()->create(['name' => 'Workshops']);
        $user = User::factory()->create();
        $past = Event::factory()->approved()->create([
            'event_category_id' => $category->id,
            'start_at' => Carbon::now('Asia/Karachi')->subDays(40)->setTime(18, 30)->utc(),
            'end_at' => Carbon::now('Asia/Karachi')->subDays(40)->setTime(20, 30)->utc(),
        ]);
        EventRegistration::factory()->create([
            'event_id' => $past->id,
            'user_id' => $user->id,
            'status' => RegistrationStatus::Registered,
        ]);
        $evening = Event::factory()->approved()->create([
            'title' => 'Evening studio',
            'event_category_id' => $category->id,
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
        $this->assertStringContainsString('Workshops', $first->reason);
        $this->assertStringContainsString(RecommendationConstant::BUCKET_EVENING, $first->reason);
    }

    public function test_a_popular_upcoming_event_explains_the_trend(): void
    {
        $user = User::factory()->create();
        $popular = Event::factory()->approved()->create([
            'title' => 'Packed hall',
            'start_at' => Carbon::now('UTC')->addDay(),
            'end_at' => Carbon::now('UTC')->addDay()->addHours(2),
        ]);
        Event::factory()->approved()->create([
            'title' => 'Quiet hall',
            'start_at' => Carbon::now('UTC')->addDay()->addHour(),
            'end_at' => Carbon::now('UTC')->addDay()->addHours(3),
        ]);

        for ($index = 0; $index < RecommendationConstant::TREND_MIN; $index++) {
            EventRegistration::factory()->create([
                'event_id' => $popular->id,
                'user_id' => User::factory(),
                'registered_at' => Carbon::now('UTC')->subDay(),
            ]);
        }

        $first = app(RecommendationService::class)->recommendFor($user)->first();

        $this->assertNotNull($first);
        $this->assertSame($popular->id, $first->event->id);
        $this->assertSame(RecommendationConstant::REASON_TREND, $first->reason);

        Livewire::withoutLazyLoading()
            ->actingAs($user)
            ->test(ParticipantDashboard::class)
            ->assertSee(RecommendationConstant::LABEL_WHY)
            ->assertSee(RecommendationConstant::REASON_TREND);
    }
}
