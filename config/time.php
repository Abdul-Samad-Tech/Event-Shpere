<?php

use App\Constants\TimeConstant;

return [

    /*
    |--------------------------------------------------------------------------
    | Viewer timezone
    |--------------------------------------------------------------------------
    |
    | Event times are shown in this timezone unless the browser has stored a
    | valid IANA zone in the viewer cookie.
    |
    */

    'viewer_timezone' => env('EVENT_DISPLAY_TIMEZONE', TimeConstant::DEFAULT_TIMEZONE),

    'cookie' => TimeConstant::COOKIE,

];
