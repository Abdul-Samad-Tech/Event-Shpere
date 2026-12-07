<?php

namespace App\Http\Controllers;

use App\Constants\RouteConstant;
use Illuminate\Http\RedirectResponse;

class LegacyCertificateVerifyController extends Controller
{
    public function __invoke(?string $code = null): RedirectResponse
    {
        return $code === null
            ? redirect()->route(RouteConstant::CERTIFICATES_VERIFY)
            : redirect()->route(RouteConstant::CERTIFICATES_VERIFY, ['code' => $code]);
    }
}
