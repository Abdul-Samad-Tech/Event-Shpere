<?php

namespace App\Constants;

final class PermissionConstant
{
    public const MANAGE_EVENTS = 'manage events';

    public const APPROVE_EVENTS = 'approve events';

    public const SCAN_ATTENDANCE = 'scan attendance';

    public const MANAGE_USERS = 'manage users';

    public const MANAGE_CERTIFICATES = 'manage certificates';

    public const MANAGE_CATEGORIES = 'manage categories';

    public const VIEW_ANALYTICS = 'view analytics';

    /**
     * @var list<string>
     */
    public const ALL = [
        self::MANAGE_EVENTS,
        self::APPROVE_EVENTS,
        self::SCAN_ATTENDANCE,
        self::MANAGE_USERS,
        self::MANAGE_CERTIFICATES,
        self::MANAGE_CATEGORIES,
        self::VIEW_ANALYTICS,
    ];

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];

        foreach (self::ALL as $permission) {
            $labels[$permission] = ucwords($permission);
        }

        return $labels;
    }
}
