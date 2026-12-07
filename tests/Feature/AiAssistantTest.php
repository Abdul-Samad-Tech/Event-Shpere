<?php

namespace Tests\Feature;

use App\Constants\AiConstant;
use App\Constants\RouteConstant;
use App\Contracts\AiProvider;
use App\Exceptions\AiRateLimitedException;
use App\Livewire\Dashboard\OrganizerDashboard;
use App\Livewire\Events\CreateEventForm;
use App\Livewire\Events\EventFaqAssistant;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Feedback;
use App\Models\User;
use App\Services\Ai\HttpAiProvider;
use App\Services\AiAssistantService;
use App\Types\AiPrompt;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\FakeAiProvider;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        config(['services.ai.key' => null]);
        Cache::flush();
    }

    public function test_create_form_drafts_a_description_from_title_and_category(): void
    {
        $organizer = User::factory()->organizer()->create();
        $category = EventCategory::factory()->create(['name' => 'Workshops']);

        Livewire::actingAs($organizer)
            ->test(CreateEventForm::class)
            ->set('title', 'Campus Robotics Night')
            ->set('event_category_id', (string) $category->id)
            ->call('draftDescription')
            ->assertSet('assistantError', '')
            ->assertSet('assistantNotice', AiConstant::LABEL_DRAFT_READY)
            ->assertSet('description', 'Campus Robotics Night is a Workshops event for the campus community. Join classmates for a focused session built around Campus Robotics Night.');
    }

    public function test_organizer_can_summarize_feedback_without_names(): void
    {
        $organizer = User::factory()->organizer()->create();
        $participant = User::factory()->participant()->create();
        $event = Event::factory()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
            'title' => 'Feedback Lab',
        ]);
        Feedback::query()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'rating' => 5,
            'comment' => 'Clear and useful.',
        ]);

        Livewire::withoutLazyLoading()
            ->actingAs($organizer)
            ->test(OrganizerDashboard::class)
            ->call('summarizeFeedback', $event->id)
            ->assertSee('anonymous responses')
            ->assertDontSee($participant->name)
            ->assertDontSee($participant->email);
    }

    public function test_faq_answers_from_public_event_facts(): void
    {
        $event = Event::factory()->approved()->create([
            'venue' => 'North Hall',
            'location' => 'Building D',
        ]);

        Livewire::test(EventFaqAssistant::class, ['event' => $event])
            ->set('question', 'Where is it held?')
            ->call('ask')
            ->assertSee('North Hall')
            ->assertSee('Building D');
    }

    public function test_prompts_keep_only_the_fields_each_feature_needs(): void
    {
        $fake = new FakeAiProvider;
        $this->app->instance(AiProvider::class, $fake);

        $organizer = User::factory()->organizer()->create([
            'name' => 'Hidden Organizer',
            'email' => 'hidden-organizer@eventsphere.test',
        ]);
        $participant = User::factory()->participant()->create([
            'name' => 'Hidden Guest',
            'email' => 'hidden-guest@eventsphere.test',
        ]);
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
            'title' => 'Palette Summit',
            'venue' => 'Lab A',
            'description' => 'A public workshop.',
        ]);
        Feedback::query()->create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'rating' => 5,
            'comment' => 'The session was clear and useful.',
        ]);

        $this->actingAs($organizer);
        $assistant = app(AiAssistantService::class);
        $assistant->generateDescription('Palette Summit', 'Talks');
        $assistant->summarizeFeedback($event);
        $assistant->answerFaq($event, 'When does it start?');

        $blob = implode("\n", array_map(fn (AiPrompt $prompt): string => $prompt->instruction."\n".$prompt->input, $fake->prompts));

        $this->assertStringNotContainsString('hidden-organizer@eventsphere.test', $blob);
        $this->assertStringNotContainsString('Hidden Organizer', $blob);
        $this->assertStringNotContainsString('hidden-guest@eventsphere.test', $blob);
        $this->assertStringNotContainsString('Hidden Guest', $blob);
        $this->assertStringContainsString('Palette Summit', $blob);
        $this->assertStringContainsString('Talks', $blob);
        $this->assertStringContainsString('The session was clear and useful.', $blob);
        $this->assertStringContainsString('Lab A', $blob);
    }

    public function test_identical_requests_are_cached_and_then_rate_limited(): void
    {
        $fake = new FakeAiProvider;
        $this->app->instance(AiProvider::class, $fake);
        $organizer = User::factory()->organizer()->create();
        $this->actingAs($organizer);
        $assistant = app(AiAssistantService::class);

        $assistant->generateDescription('Same Title', 'Talks');
        $assistant->generateDescription('Same Title', 'Talks');

        $this->assertSame(1, $fake->calls);

        for ($index = 0; $index < AiConstant::RATE_MAX - 1; $index++) {
            $assistant->generateDescription('Rate '.$index, 'Talks');
        }

        $this->expectException(AiRateLimitedException::class);
        $assistant->generateDescription('Rate overflow', 'Talks');
    }

    public function test_http_provider_keeps_the_key_out_of_the_prompt_body(): void
    {
        Http::fake([
            'https://example.test/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'A campus description.']],
                ],
            ]),
        ]);

        $provider = new HttpAiProvider('sk-header-only', 'https://example.test/v1/chat/completions', 'test-model');
        $text = $provider->complete(new AiPrompt(
            AiConstant::PURPOSE_DESCRIPTION,
            AiConstant::INSTRUCTION_DESCRIPTION,
            "Title: Night Market\nCategory: Social",
        ));

        $this->assertSame('A campus description.', $text);
        Http::assertSent(function ($request): bool {
            return $request->hasHeader('Authorization', 'Bearer sk-header-only')
                && str_contains($request->body(), 'Night Market')
                && ! str_contains($request->body(), 'sk-header-only');
        });
    }

    public function test_rendered_pages_do_not_expose_the_api_key(): void
    {
        config(['services.ai.key' => 'sk-test-sentinel-should-not-leak']);
        $event = Event::factory()->approved()->create();

        $this->get(route(RouteConstant::EVENTS_SHOW, $event))
            ->assertOk()
            ->assertSee(AiConstant::LABEL_FAQ)
            ->assertDontSee('sk-test-sentinel-should-not-leak');
    }
}
