<?php

namespace App\Http\Controllers;

use App\Constants\RouteConstant;
use App\Services\DemoLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    public function __invoke(Request $request, DemoLoginService $demo): RedirectResponse
    {
        abort_unless($demo->enabled(), 404);

        $user = $demo->userForRole((string) $request->input('role', ''));

        if ($user === null) {
            return back()->with('status', 'That demo account is not available. Seed the demo users and try again.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route(RouteConstant::DASHBOARD);
    }
}
