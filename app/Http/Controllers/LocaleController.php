<?php

namespace App\Http\Controllers;

use App\Constants\LocaleConstant;
use App\Constants\RouteConstant;
use App\Services\LocaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request, LocaleService $locales): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(LocaleConstant::LOCALES)],
        ]);

        $locales->remember($validated['locale'], $request->user());

        return redirect()->back(fallback: route(RouteConstant::HOME));
    }
}
