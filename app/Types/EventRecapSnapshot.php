<?php

namespace App\Types;

readonly class EventRecapSnapshot
{
    public function __construct(
        public string $name,
        public string $eventTitle,
        public int $eventsAttended,
        public float $hours,
        public string $hoursLabel,
        public int $points,
        public int $badges,
        public string $imageUrl,
    ) {}
}
