<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

class FlashProductTour
{
    public function handle(Login $event): void
    {
        $role = $event->user->getRoleNames()->first();

        if (! is_string($role) || $role === '') {
            return;
        }

        // Persist (not flash) so the flag survives redirects like onboarding;
        // the tour component forgets it once rendered.
        session()->put('product_tour', $role);
    }
}
