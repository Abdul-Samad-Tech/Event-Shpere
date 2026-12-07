<?php

namespace App\Http\Controllers;

use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Services\OnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route(RouteConstant::LOGIN);
        }

        if ($user->hasRole(RoleConstant::ROLE_ADMIN)) {
            return redirect('/admin');
        }

        if ($user->hasRole(RoleConstant::ROLE_ORGANIZER)) {
            return redirect()->route(RouteConstant::DASHBOARD_ORGANIZER);
        }

        if (app(OnboardingService::class)->needsOnboarding($user)) {
            return redirect()->route(RouteConstant::ONBOARDING);
        }

        return redirect()->route(RouteConstant::DASHBOARD_PARTICIPANT);
    }
}
