<?php

namespace App\Http\Controllers;

use App\Constants\DoorOpsConstant;
use App\Models\Event;
use App\Services\CheckInSyncService;
use App\Types\OfflineCheckInItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckInSyncController extends Controller
{
    public function roster(Event $event, CheckInSyncService $syncService): JsonResponse
    {
        $user = auth()->user();

        if ($user === null || ! $syncService->canScan($user, $event)) {
            abort(403);
        }

        return response()->json($syncService->roster($event));
    }

    public function sync(Request $request, Event $event, CheckInSyncService $syncService): JsonResponse
    {
        $user = auth()->user();

        if ($user === null || ! $syncService->canScan($user, $event)) {
            abort(403);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'max:500'],
            'items.*.attendanceId' => ['required', 'integer'],
            'items.*.payload' => ['required', 'string', 'max:128'],
            'items.*.scannedAtUtc' => ['required', 'string', 'max:40'],
            'items.*.gate' => ['nullable', 'string', Rule::in(DoorOpsConstant::GATES)],
        ]);

        $items = [];

        foreach ($validated['items'] as $row) {
            $items[] = new OfflineCheckInItem(
                attendanceId: (int) $row['attendanceId'],
                payload: (string) $row['payload'],
                scannedAtUtc: (string) $row['scannedAtUtc'],
                gate: isset($row['gate']) ? (string) $row['gate'] : null,
            );
        }

        return response()->json($syncService->sync($event, $user, $items));
    }
}
