<?php

namespace Tests\Feature;

use App\Constants\RouteConstant;
use App\Http\Responses\FilamentLogoutResponse;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Tests\TestCase;

class AdminAuthRedirectTest extends TestCase
{
    public function test_admin_login_route_redirects_to_app_login(): void
    {
        $this->get('/admin/login')->assertRedirect(route(RouteConstant::LOGIN));
    }

    public function test_guest_admin_dashboard_redirects_to_filament_login_then_app_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertRedirect(route(RouteConstant::LOGIN));
    }

    public function test_filament_logout_response_redirects_to_app_login(): void
    {
        $response = app(LogoutResponseContract::class);

        $this->assertInstanceOf(FilamentLogoutResponse::class, $response);
        $this->assertSame(
            route(RouteConstant::LOGIN),
            $response->toResponse(request())->getTargetUrl(),
        );
    }
}
