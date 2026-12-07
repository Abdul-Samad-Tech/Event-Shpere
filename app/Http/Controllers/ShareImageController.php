<?php

namespace App\Http\Controllers;

use App\Constants\ShareConstant;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\ShareImageService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ShareImageController extends Controller
{
    public function __invoke(Event $event, ShareImageService $images): BinaryFileResponse
    {
        if ($event->status !== EventStatus::Approved) {
            abort(404);
        }

        return response()->file($images->absolutePath($event), [
            'Content-Type' => ShareConstant::IMAGE_TYPE,
            'Cache-Control' => ShareConstant::CACHE_CONTROL,
        ]);
    }
}
