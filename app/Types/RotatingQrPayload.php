<?php

namespace App\Types;

final class RotatingQrPayload
{
    public function __construct(
        public readonly int $attendanceId,
        public readonly int $window,
        public readonly string $token,
        public readonly string $raw,
    ) {
    }
}
