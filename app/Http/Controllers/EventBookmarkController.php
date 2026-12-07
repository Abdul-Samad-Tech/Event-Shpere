<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventBookmarkController extends Controller
{
    public function __invoke(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->status === EventStatus::Approved, 404);

        $request->user()->bookmarkedEvents()->toggle([$event->id]);

        return redirect()->back();
    }
}
