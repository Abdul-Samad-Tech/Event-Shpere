<?php

namespace App\Http\Controllers;

use App\Constants\ShareConstant;
use App\Models\Event;
use App\Services\EventRecapService;
use App\Services\ShareImageService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecapImageController extends Controller
{
    public function __invoke(
        Event $event,
        EventRecapService $recaps,
        ShareImageService $images,
    ): BinaryFileResponse {
        $user = auth()->user();

        if ($user === null || ! $recaps->eligible($user, $event)) {
            abort(404);
        }

        $snapshot = $recaps->snapshot($user, $event);

        return response()->file($images->recapAbsolutePath($user, $event, $snapshot), [
            'Content-Type' => ShareConstant::IMAGE_TYPE,
            'Cache-Control' => ShareConstant::CACHE_CONTROL,
            'Content-Disposition' => 'inline; filename="'.$event->slug.'-recap.png"',
        ]);
    }
}
