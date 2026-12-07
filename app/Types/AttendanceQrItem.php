<?php

namespace App\Types;

final class AttendanceQrItem
{
    public function __construct(
        public readonly int $registrationId,
        public readonly string $eventTitle,
        public readonly string $statusLabel,
        public readonly string $svg,
        public readonly bool $checkedIn,
    ) {
    }
}
