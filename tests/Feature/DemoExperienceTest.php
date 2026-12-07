<?php

namespace Tests\Feature;

use App\Constants\DemoConstant;
use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Models\User;
use App\Services\DemoLoginService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function demoUser(string $role): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $email = collect(app(DemoLoginService::class)->accounts())
            ->get($role)['email'] ?? null;

        $this->assertIsString($email);

        $user = User::factory()->create(['email' => $email]);
        $user->assignRole($role);

        return $user;
    }

    public function test_demo_login_is_not_found_when_demo_mode_is_disabled(): void
    {
        config(['app.demo_mode' => false]);
        $this->demoUser(RoleConstant::ROLE_PARTICIPANT);

        $this->post(route(RouteConstant::DEMO_LOGIN), ['role' => RoleConstant::ROLE_PARTICIPANT])
            ->assertNotFound();

        $this->assertGuest();
    }

    public function test_demo_login_signs_in_the_role_and_redirects_to_dashboard_when_enabled(): void
    {
        config(['app.demo_mode' => true]);
        $user = $this->demoUser(RoleConstant::ROLE_PARTICIPANT);

        $response = $this->post(route(RouteConstant::DEMO_LOGIN), ['role' => RoleConstant::ROLE_PARTICIPANT]);

        $response->assertRedirect(route(RouteConstant::DASHBOARD));
        $this->assertAuthenticatedAs($user);
    }

    public function test_demo_login_redirects_back_when_the_account_is_missing(): void
    {
        config(['app.demo_mode' => true]);

        $this->post(route(RouteConstant::DEMO_LOGIN), ['role' => RoleConstant::ROLE_ADMIN])
            ->assertRedirect();

        $this->assertGuest();
    }

    public function test_demo_login_rejects_an_unknown_role(): void
    {
        config(['app.demo_mode' => true]);

        $this->post(route(RouteConstant::DEMO_LOGIN), ['role' => 'superuser'])
            ->assertRedirect();

        $this->assertGuest();
    }

    public function test_login_page_hides_demo_roles_when_demo_mode_is_disabled(): void
    {
        config(['app.demo_mode' => false]);

        $this->get(route(RouteConstant::LOGIN))
            ->assertOk()
            ->assertDontSee('Open a role');
    }

    public function test_login_page_shows_demo_roles_when_demo_mode_is_enabled(): void
    {
        config(['app.demo_mode' => true]);

        $this->get(route(RouteConstant::LOGIN))
            ->assertOk()
            ->assertSee('Open a role');
    }

    public function test_demo_picks_cover_every_seeded_role(): void
    {
        $roles = array_column(DemoConstant::PICKS, 'role');

        $this->assertEqualsCanonicalizing(RoleConstant::ALL, $roles);
    }
}
