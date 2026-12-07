<?php

namespace Tests\Feature;

use App\Constants\HomeConstant;
use App\Constants\LocaleConstant;
use App\Constants\RouteConstant;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
