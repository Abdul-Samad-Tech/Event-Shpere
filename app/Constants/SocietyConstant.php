<?php

namespace App\Constants;

final class SocietyConstant
{
    public const NAME_MAX = 255;

    public const SLUG_MAX = 255;

    public const DESCRIPTION_MAX = 2000;

    public const TIMELINE_LIMIT = 6;

    public const DASHBOARD_LIMIT = 4;

    public const LABEL_SOCIETY = 'Society';

    public const LABEL_NONE = 'No society';

    public const LABEL_FOLLOW = 'Follow';

    public const LABEL_FOLLOWING = 'Following';

    public const LABEL_ABOUT = 'About';

    public const LABEL_UPCOMING = 'Upcoming events';

    public const LABEL_PAST = 'Past events';

    public const LABEL_FOLLOWERS = 'Followers';

    public const LABEL_EMPTY_UPCOMING = 'No upcoming events yet.';

    public const LABEL_EMPTY_PAST = 'No past events yet.';

    public const LABEL_EMPTY_ABOUT = 'This society has not added a description yet.';

    public const MESSAGE_APPROVED = ':society published :event.';

    public static function approvedMessage(string $society, string $event): string
    {
        return __(':society published :event.', [
            'society' => $society,
            'event' => $event,
        ]);
    }
}
