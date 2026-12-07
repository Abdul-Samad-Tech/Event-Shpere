<?php

namespace App\Http\Controllers;

use App\Services\EventDayService;
use Illuminate\Http\JsonResponse;

class EventDayController extends Controller
{
    public function show(EventDayService $eventDay): JsonResponse
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $snapshot = $eventDay->forUser($user);

        return response()->json([
            'eventDay' => $snapshot?->toArray(),
        ]);
    }
}
