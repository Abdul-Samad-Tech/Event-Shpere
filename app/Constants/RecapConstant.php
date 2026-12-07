<?php

namespace App\Constants;

final class RecapConstant
{
    public const LABEL_TITLE = 'Your event recap';

    public const LABEL_SHARE = 'Share recap image';

    public const LABEL_DOWNLOAD = 'Download image';

    public const LABEL_EVENTS = 'Events attended';

    public const LABEL_HOURS = 'Hours';

    public const LABEL_POINTS = 'Points';

    public const LABEL_BADGES = 'Badges';

    public const LABEL_EMPTY = 'Check in to an event to unlock your recap card.';

    public const LABEL_ENDED_ONLY = 'Your shareable recap appears once this event ends.';

    public const DIRECTORY = 'recap-images';

    public static function hoursLabel(float $hours): string
    {
        $rounded = round($hours, $hours >= 10 ? 0 : 1);

        return $rounded.'h';
    }
}
