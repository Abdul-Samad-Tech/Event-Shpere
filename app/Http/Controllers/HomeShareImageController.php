<?php

namespace App\Http\Controllers;

use App\Constants\ShareConstant;
use App\Services\ShareImageService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HomeShareImageController extends Controller
{
    public function __invoke(ShareImageService $images): BinaryFileResponse
    {
        return response()->file($images->homeAbsolutePath(), [
            'Content-Type' => ShareConstant::IMAGE_TYPE,
            'Cache-Control' => ShareConstant::CACHE_CONTROL,
        ]);
    }
}
