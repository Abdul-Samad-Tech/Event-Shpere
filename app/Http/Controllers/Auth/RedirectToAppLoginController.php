<?php

namespace App\Http\Controllers\Auth;

use App\Constants\RouteConstant;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class RedirectToAppLoginController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return redirect()->route(RouteConstant::LOGIN);
    }
}
