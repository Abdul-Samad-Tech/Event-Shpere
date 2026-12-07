<?php

namespace App\Services;

use App\Constants\EventLocationConstant;
use App\Models\Event;
use App\Types\EventLocationLinks;
use Illuminate\Support\Str;

class EventLocationService
{
    public function linksForEvent(Event $event): ?EventLocationLinks
    {
        return $this->linksFor(
            (string) $event->venue,
            (string) ($event->location ?? ''),
        );
    }

    public function linksFor(string $venue, string $location): ?EventLocationLinks
    {
        $query = $this->mapsQuery($venue, $location);

        if ($query === '') {
            return null;
        }

        $encoded = rawurlencode($query);

        return new EventLocationLinks(
            query: $query,
            mapsUrl: EventLocationConstant::MAPS_SEARCH_BASE.$encoded,
            embedUrl: EventLocationConstant::MAPS_EMBED_BASE.$encoded.EventLocationConstant::MAPS_EMBED_SUFFIX,
            directionsUrl: EventLocationConstant::MAPS_DIRECTIONS_BASE.$encoded,
            calendarAddress: $query,
        );
    }

    public function mapsQuery(string $venue, string $location): string
    {
        $venue = trim($venue);
        $location = trim($location);

        if ($venue === '' && $location === '') {
            return '';
        }

        if ($location === '') {
            return $venue;
        }

        if ($this->shouldOmitVenue($venue, $location)) {
            return $location;
        }

        return $venue.', '.$location;
    }

    public function calendarAddress(Event $event): string
    {
        $links = $this->linksForEvent($event);

        return $links?->calendarAddress ?? trim((string) $event->venue);
    }

    private function shouldOmitVenue(string $venue, string $location): bool
    {
        if ($venue === '') {
            return true;
        }

        $venueLower = Str::lower($venue);
        $locationLower = Str::lower($location);

        return $venueLower === $locationLower
            || Str::contains($locationLower, $venueLower);
    }
}
