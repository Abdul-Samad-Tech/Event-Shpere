<?php

namespace App\Constants;

final class EventLocationConstant
{
    public const MAX_LENGTH = 255;

    public const LABEL_VENUE = 'Venue';

    public const LABEL_LOCATION = 'Location';

    public const LABEL_MAP = 'Map';

    public const LABEL_OPEN_MAPS = 'Open in Google Maps';

    public const LABEL_DIRECTIONS = 'Get directions';

    public const HINT_VENUE = 'Hall, room, or building name (for example Main Auditorium).';

    public const HINT_LOCATION = 'Full campus address so attendees can find the event on the map.';

    public const PLACEHOLDER_VENUE = 'Main Auditorium';

    public const PLACEHOLDER_LOCATION = 'FAST-NUCES, Faisal Town, Lahore';

    public const MAPS_SEARCH_BASE = 'https://www.google.com/maps/search/?api=1&query=';

    public const MAPS_DIRECTIONS_BASE = 'https://www.google.com/maps/dir/?api=1&destination=';

    public const MAPS_EMBED_BASE = 'https://maps.google.com/maps?q=';

    public const MAPS_EMBED_SUFFIX = '&hl=en&z=16&output=embed';
}
