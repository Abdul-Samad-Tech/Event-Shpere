<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceExport;
use App\Models\Event;
use App\Services\CheckInSyncService;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttendanceExportController extends Controller
{
    public function __invoke(Event $event, CheckInSyncService $syncService): BinaryFileResponse
    {
        $user = auth()->user();

        if ($user === null || ! $syncService->canScan($user, $event)) {
            abort(403);
        }

        return Excel::download(
            new AttendanceExport($event),
            Str::slug($event->title).'-attendance.xlsx',
        );
    }
}
