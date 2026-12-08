<?php

namespace Tests\Feature;

use App\Constants\AiConstant;
use App\Constants\RouteConstant;
use App\Contracts\AiProvider;
use App\Exceptions\AiRateLimitedException;
use App\Livewire\Events\CreateEventForm;
use App\Livewire\Events\EditEventForm;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\Society;
use App\Models\User;
use App\Services\Ai\LocalAiProvider;
use App\Services\AiAssistantService;
use App\Services\CertificateService;
use App\Types\AiPrompt;
use App\Types\EventCopilot;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizerCopilotTest extends TestCase
{
    use RefreshDatabase;

    public function test_copilot_returns_structured_output_with_fake_provider(): void
    {
        $this->fakeProvider([
            'tagline' => 'A night of robotics',
            'description' => 'Strap in for a hands-on robotics night.',
            'whatsapp_caption' => 'Join us for robotics night!',
            'hashtags' => ['robotics', 'campus', 'tech', 'students', 'events', 'extra-tag'],
            'description_urdu' => 'روبوٹکس کی ایک دلچسپ رات۔',
            'admin_panel' => 'https://evil.test',
        ]);

        $copilot = app(AiAssistantService::class)->generateCopilot('Robotics Night', 'Technology');

        $this->assertInstanceOf(EventCopilot::class, $copilot);
        $this->assertSame('A night of robotics', $copilot->tagline);
        $this->assertSame('Strap in for a hands-on robotics night.', $copilot->description);
        $this->assertSame('Join us for robotics night!', $copilot->whatsappCaption);
        $this->assertSame('روبوٹکس کی ایک دلچسپ رات۔', $copilot->descriptionUrdu);
        $this->assertCount(AiConstant::COPILOT_HASHTAGS_MAX, $copilot->hashtags);
        $this->assertSame(['robotics', 'campus', 'tech', 'students', 'events'], $copilot->hashtags);
    }

    public function test_copilot_returns_null_on_invalid_output(): void
    {
        $this->fakeProvider('this is not json');

        $this->assertNull(app(AiAssistantService::class)->generateCopilot('Robotics Night', 'Technology'));
    }

    public function test_copilot_rate_limit_throws_after_max_attempts(): void
    {
        $this->fakeProvider(['tagline' => 'T', 'description' => 'D']);
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->organizer()->create();
        $this->actingAs($user);

        for ($i = 0; $i < AiConstant::RATE_MAX; $i++) {
            app(AiAssistantService::class)->generateCopilot('Event number '.$i, 'Technology');
        }

        $this->expectException(AiRateLimitedException::class);

        app(AiAssistantService::class)->generateCopilot('One more event', 'Technology');
    }

    public function test_local_provider_produces_valid_copilot_without_api_key(): void
    {
        $this->app->instance(AiProvider::class, new LocalAiProvider);

        $copilot = app(AiAssistantService::class)->generateCopilot(
            'Robotics Night',
            'Technology',
            'Robotics Society',
            'Dec 1, 2026 6:00 PM',
            'Main Hall',
        );

        $this->assertInstanceOf(EventCopilot::class, $copilot);
        $this->assertNotSame('', $copilot->tagline);
        $this->assertNotSame('', $copilot->description);
        $this->assertNotSame('', $copilot->whatsappCaption);
        $this->assertCount(5, $copilot->hashtags);
        $this->assertNotSame('', $copilot->descriptionUrdu);
        $this->assertLessThanOrEqual(AiConstant::COPILOT_TAGLINE_LIMIT, mb_strlen($copilot->tagline));
    }

    public function test_create_form_assist_fills_fields_without_saving(): void
    {
        $this->fakeProvider([
            'tagline' => 'Build. Break. Repeat.',
            'description' => 'A full-day hackathon for campus builders.',
            'whatsapp_caption' => 'Hackathon this weekend!',
            'hashtags' => ['hackathon', 'coding', 'campus'],
            'description_urdu' => 'ہیکاتھون misplaced',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);

        $organizer = User::factory()->organizer()->create();
        $category = EventCategory::factory()->create();

        Livewire::actingAs($organizer)
            ->test(CreateEventForm::class)
            ->set('title', 'Campus Hackathon')
            ->set('event_category_id', (string) $category->id)
            ->call('assistCopilot')
            ->assertSet('copilotGenerated', true)
            ->assertSet('copilotTagline', 'Build. Break. Repeat.')
            ->assertSet('copilotWhatsapp', 'Hackathon this weekend!')
            ->assertSet('copilotHashtags', '#hackathon #coding #campus')
            ->assertSet('description', 'A full-day hackathon for campus builders.')
            ->assertSet('assistantNotice', AiConstant::LABEL_COPILOT_READY);

        $this->assertSame(0, Event::count());
    }

    public function test_edit_form_assist_fills_fields_without_saving(): void
    {
        $this->fakeProvider([
            'tagline' => 'New tagline',
            'description' => 'Improved description text.',
            'whatsapp_caption' => 'Caption',
            'hashtags' => ['tag'],
            'description_urdu' => 'نئی تفصیل',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);

        $organizer = User::factory()->organizer()->create();
        $category = EventCategory::factory()->create();
        $event = Event::factory()->approved()->create([
            'organizer_id' => $organizer->id,
            'created_by' => $organizer->id,
            'event_category_id' => $category->id,
        ]);

        Livewire::actingAs($organizer)
            ->test(EditEventForm::class, ['event' => $event])
            ->call('assistCopilot')
            ->assertSet('copilotGenerated', true)
            ->assertSet('copilotTagline', 'New tagline')
            ->assertSet('description', 'Improved description text.');

        $this->assertSame($event->description, $event->fresh()->description);
    }

    public function test_linkedin_url_contains_verify_link_and_is_encoded(): void
    {
        $user = User::factory()->create();
        $society = Society::factory()->create(['name' => 'Robotics & AI Society']);
        $event = Event::factory()->approved()->create([
            'title' => 'Robotics & AI Night',
            'society_id' => $society->id,
        ]);
        $registration = EventRegistration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);
        $certificate = Certificate::query()->create([
            'registration_id' => $registration->id,
            'file_path' => 'certificates/TESTCERT123.pdf',
            'issued_at' => Carbon::parse('2026-01-15 10:00:00', 'UTC'),
            'verification_code' => 'TESTCERT123',
        ]);

        $url = app(CertificateService::class)->linkedinUrl($certificate);

        $this->assertStringStartsWith('https://www.linkedin.com/profile/add?', $url);

        parse_str((string) parse_url($url, PHP_URL_QUERY), $params);

        $this->assertSame('CERTIFICATION_NAME', $params['startTask']);
        $this->assertSame('Robotics & AI Night', $params['name']);
        $this->assertSame('Robotics & AI Society', $params['organizationName']);
        $this->assertSame('2026', (string) $params['issueYear']);
        $this->assertSame('1', (string) $params['issueMonth']);
        $this->assertSame('TESTCERT123', $params['certId']);
        $this->assertSame(
            route(RouteConstant::CERTIFICATES_VERIFY, ['code' => 'TESTCERT123']),
            $params['certUrl'],
        );
        $this->assertStringContainsString('Robotics+%26+AI+Society', $url);
    }

    /**
     * @param  array<string, mixed>|string  $payload
     */
    private function fakeProvider(array|string $payload): void
    {
        $json = is_string($payload) ? $payload : (string) json_encode($payload);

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
