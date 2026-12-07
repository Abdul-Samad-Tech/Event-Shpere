<?php

namespace Tests\Feature;

use App\Constants\HomeConstant;
use App\Constants\LocaleConstant;
use App\Constants\RouteConstant;
use App\Models\Event;
use App\Models\Feedback;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LandingSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_home_renders_bento_features_role_tabs_and_event_rail(): void
    {
        Event::factory()->approved()->count(2)->create();

        $this->get(route(RouteConstant::HOME))
            ->assertOk()
            ->assertSee('es-home-features-grid', false)
            ->assertSee('es-feature-tile', false)
            ->assertSee('role="tablist"', false)
            ->assertSee('role="tabpanel"', false)
            ->assertSee('es-landing-rail', false)
            ->assertSee('es-seats-ring', false)
            ->assertSee('es-slim-grid', false)
            ->assertSee('id="home-rail-title"', false)
            ->assertSee(__(HomeConstant::LABEL_FEATURES_TITLE), false)
            ->assertSee(__(HomeConstant::LABEL_ROLES_TITLE), false);
    }

    public function test_role_tabs_have_accessible_aria_wiring(): void
    {
        $html = $this->get(route(RouteConstant::HOME))->assertOk()->getContent();

        foreach (['student', 'organizer', 'admin'] as $role) {
            $this->assertStringContainsString('id="role-tab-'.$role.'"', $html);
            $this->assertStringContainsString('id="role-panel-'.$role.'"', $html);
            $this->assertStringContainsString('aria-controls="role-panel-'.$role.'"', $html);
            $this->assertStringContainsString('aria-labelledby="role-tab-'.$role.'"', $html);
        }

        $this->assertSame(3, substr_count($html, 'role="tab"'));
        $this->assertSame(3, substr_count($html, 'role="tabpanel"'));
    }

    public function test_guest_sees_bookmark_login_links_and_cannot_post_bookmark(): void
    {
        $event = Event::factory()->approved()->create();

        $this->get(route(RouteConstant::HOME))
            ->assertOk()
            ->assertSee('es-rail-card-bookmark', false);

        $this->post(route(RouteConstant::EVENTS_BOOKMARK, $event))
            ->assertRedirect(route(RouteConstant::LOGIN));

        $this->assertDatabaseMissing('event_bookmarks', ['event_id' => $event->id]);
    }

    public function test_user_can_toggle_event_bookmark_from_landing(): void
    {
        $user = User::factory()->participant()->create();
        $event = Event::factory()->approved()->create();

        $this->actingAs($user)
            ->from(route(RouteConstant::HOME))
            ->post(route(RouteConstant::EVENTS_BOOKMARK, $event))
            ->assertRedirect(route(RouteConstant::HOME));

        $this->assertDatabaseHas('event_bookmarks', [
            'user_id' => $user->id,
            'event_id' => $event->id,
        ]);

        $this->actingAs($user)
            ->from(route(RouteConstant::HOME))
            ->post(route(RouteConstant::EVENTS_BOOKMARK, $event))
            ->assertRedirect(route(RouteConstant::HOME));

        $this->assertDatabaseMissing('event_bookmarks', [
            'user_id' => $user->id,
            'event_id' => $event->id,
        ]);
    }

    public function test_bookmark_rejects_unapproved_events(): void
    {
        $user = User::factory()->participant()->create();
        $event = Event::factory()->pending()->create();

        $this->actingAs($user)
            ->post(route(RouteConstant::EVENTS_BOOKMARK, $event))
            ->assertNotFound();
    }

    public function test_home_renders_stats_band_faq_cta_and_footer_columns(): void
    {
        $this->get(route(RouteConstant::HOME))
            ->assertOk()
            ->assertSee('es-home-band', false)
            ->assertSee('es-band-stat', false)
            ->assertSee('es-how-line-fill', false)
            ->assertSee('es-faq-list', false)
            ->assertSee('es-cta-card', false)
            ->assertSee('es-home-footer-col', false)
            ->assertSee(__(HomeConstant::LABEL_BAND_TITLE), false)
            ->assertSee(__(HomeConstant::LABEL_FAQ_TITLE), false)
            ->assertSee(__(HomeConstant::LABEL_CTA_TITLE), false);
    }

    public function test_faq_uses_details_elements_and_emits_faqpage_jsonld(): void
    {
        $html = $this->get(route(RouteConstant::HOME))->assertOk()->getContent();

        $this->assertSame(5, substr_count($html, '<details class="es-faq-item"'));
        $this->assertSame(5, substr_count($html, '<summary class="es-faq-q"'));
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
        $this->assertStringContainsString('"@type":"Question"', $html);
    }

    public function test_home_emits_open_graph_twitter_and_canonical_tags(): void
    {
        $this->get(route(RouteConstant::HOME))
            ->assertOk()
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee(route(RouteConstant::SHARE_HOME), false);
    }

    public function test_home_share_image_is_served_as_png(): void
    {
        $this->get(route(RouteConstant::SHARE_HOME))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_testimonials_rail_renders_feedback_when_present(): void
    {
        $user = User::factory()->participant()->create();
        $event = Event::factory()->approved()->create();

        Feedback::create([
            'user_id' => $user->id,
            'event_id' => $event->id,
            'rating' => 5,
            'comment' => 'Best event this semester.',
        ]);

        Cache::forget(HomeConstant::CACHE_KEY);

        $this->get(route(RouteConstant::HOME))
            ->assertOk()
            ->assertSee('es-home-voices', false)
            ->assertSee('Best event this semester.', false);
    }

    public function test_urdu_landing_translates_new_sections(): void
    {
        $this->withCookie(LocaleConstant::COOKIE, LocaleConstant::UR)
            ->get(route(RouteConstant::HOME))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee(__(HomeConstant::LABEL_FEATURES_TITLE), false)
            ->assertSee(__(HomeConstant::LABEL_ROLE_STUDENT), false);
    }
}
