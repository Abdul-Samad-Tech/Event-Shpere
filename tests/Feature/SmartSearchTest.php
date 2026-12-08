<?php

namespace Tests\Feature;

use App\Constants\AiConstant;
use App\Constants\RouteConstant;
use App\Contracts\AiProvider;
use App\Livewire\Events\BrowseEvents;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\Services\RecommendationService;
use App\Types\AiPrompt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class SmartSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_sentence_search_maps_to_whitelisted_filters(): void
    {
        $category = EventCategory::factory()->create(['name' => 'Tech']);
        $user = User::factory()->create();

        $this->fakeProvider([
            'keyword' => 'robotics',
            'category' => 'Tech',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-07',
            'free' => true,
            'admin_panel' => 'https://evil.test',
        ]);

        Livewire::actingAs($user)
            ->test(BrowseEvents::class)
            ->set('search', 'free robotics events in tech next week')
            ->assertSet('search', 'robotics')
            ->assertSet('category_id', (string) $category->id)
            ->assertSet('date_from', '2026-12-01')
            ->assertSet('date_to', '2026-12-07');
    }

    public function test_unknown_keys_and_invalid_values_are_ignored(): void
    {
        $user = User::factory()->create();

        $this->fakeProvider([
            'keyword' => 'ai',
            'category' => 'Does Not Exist',
            'date_from' => 'not-a-date',
            'date_to' => '2026-13-40',
            'free' => 'maybe',
            'query' => 'DROP TABLE events',
        ]);

        Livewire::actingAs($user)
            ->test(BrowseEvents::class)
            ->set('search', 'show me ai events please')
            ->assertSet('search', 'ai')
            ->assertSet('category_id', '')
            ->assertSet('date_from', '')
            ->assertSet('date_to', '');
    }

    public function test_short_queries_never_call_the_assistant(): void
    {
        $user = User::factory()->create();
        $fake = new class implements AiProvider
        {
            public int $calls = 0;

            public function complete(AiPrompt $prompt): string
            {
                $this->calls++;

                return '{}';
            }
        };
        $this->app->instance(AiProvider::class, $fake);

        Livewire::actingAs($user)
            ->test(BrowseEvents::class)
            ->set('search', 'tech')
            ->assertSet('search', 'tech')
            ->assertSet('category_id', '');

        $this->assertSame(0, $fake->calls);
    }

    public function test_rate_limit_falls_back_to_plain_keyword_search(): void
    {
        $user = User::factory()->create();
        EventCategory::factory()->create(['name' => 'Tech']);

        $this->fakeProvider([
            'keyword' => 'robotics',
            'category' => 'Tech',
            'date_from' => '2026-12-01',
            'date_to' => null,
            'free' => false,
        ]);

        $key = 'ai-assistant:user:'.$user->id;

        for ($i = 0; $i < AiConstant::RATE_MAX; $i++) {
            RateLimiter::hit($key, AiConstant::RATE_DECAY_SECONDS);
        }

        $sentence = 'free robotics events in tech next week';

        Livewire::actingAs($user)
            ->test(BrowseEvents::class)
            ->set('search', $sentence)
            ->assertSet('search', $sentence)
            ->assertSet('category_id', '');
    }

    public function test_local_provider_parses_a_sentence_without_an_api_key(): void
    {
        EventCategory::factory()->create(['name' => 'Tech']);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(BrowseEvents::class)
            ->set('search', 'free robotics events tomorrow in tech')
            ->assertSet('category_id', fn (string $id): bool => $id !== '')
            ->assertSet('date_from', now('UTC')->addDay()->toDateString())
            ->assertSet('date_to', now('UTC')->addDay()->toDateString())
            ->assertSet('search', 'robotics');
    }

    public function test_match_percent_is_null_without_signals_and_set_with_interest(): void
    {
        $category = EventCategory::factory()->create();
        $event = Event::factory()->approved()->create(['event_category_id' => $category->id]);

        $stranger = User::factory()->create();
        $this->assertNull(app(RecommendationService::class)->matchPercent($stranger, $event));

        $fan = User::factory()->create(['interest_category_ids' => [$category->id]]);
        $percent = app(RecommendationService::class)->matchPercent($fan, $event);

        $this->assertIsInt($percent);
        $this->assertGreaterThanOrEqual(45, $percent);
        $this->assertLessThanOrEqual(98, $percent);
        $this->assertNotNull(app(RecommendationService::class)->fitReason($fan, $event));
    }

    public function test_match_chip_is_hidden_for_guests_on_browse(): void
    {
        EventCategory::factory()->create();
        Event::factory()->approved()->create();

        $this->get(route(RouteConstant::EVENTS_INDEX))
            ->assertOk()
            ->assertDontSee('% match', false);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function fakeProvider(array $payload): void
    {
        $json = (string) json_encode($payload);

        $this->app->instance(AiProvider::class, new class($json) implements AiProvider
        {
            public function __construct(private readonly string $json) {}

            public function complete(AiPrompt $prompt): string
            {
                return $this->json;
            }
        });
    }
}
