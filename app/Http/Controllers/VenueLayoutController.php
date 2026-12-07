<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\VenueLayoutService;
use Illuminate\Http\JsonResponse;

class VenueLayoutController extends Controller
{
    public function show(Event $event, VenueLayoutService $layoutService): JsonResponse
    {
        return response()->json($layoutService->toPayload($event));
    }
}
