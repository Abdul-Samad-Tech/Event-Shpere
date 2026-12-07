<?php

namespace Tests\Feature;

use App\Constants\RouteConstant;
use Tests\TestCase;

class AdminPanelAssetsTest extends TestCase
{
    public function test_admin_login_sends_guests_to_the_app_login_page(): void
    {
        $this->get('/admin/login')->assertRedirect(route(RouteConstant::LOGIN));
        $this->get(route(RouteConstant::LOGIN))->assertOk()->assertSeeVolt('pages.auth.login');
    }
}
