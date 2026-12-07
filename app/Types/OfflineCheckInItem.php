<?php

namespace App\Types;

final class OfflineCheckInItem
{
    public function __construct(
        public readonly int $attendanceId,
        public readonly string $payload,
        public readonly string $scannedAtUtc,
        public readonly ?string $gate = null,
    ) {}
}
