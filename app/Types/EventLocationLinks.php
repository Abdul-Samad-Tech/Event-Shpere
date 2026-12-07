<?php

namespace App\Types;

final class EventLocationLinks
{
    public function __construct(
        public readonly string $query,
        public readonly string $mapsUrl,
        public readonly string $embedUrl,
        public readonly string $directionsUrl,
        public readonly string $calendarAddress,
    ) {}
}
