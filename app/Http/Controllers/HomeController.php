<?php

namespace App\Http\Controllers;

use App\Services\HomeService;
use App\Services\ShareImageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request, HomeService $home, ShareImageService $images): View
    {
        return view('welcome', [
            ...$home->payload($request->user()),
            'shareMeta' => $images->homeMeta(),
        ]);
    }
}
