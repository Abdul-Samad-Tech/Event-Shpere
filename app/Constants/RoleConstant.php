<?php

namespace App\Constants;

final class RoleConstant
{
    public const ROLE_ADMIN = 'admin';

    public const ROLE_ORGANIZER = 'organizer';

    public const ROLE_PARTICIPANT = 'participant';

    /**
     * @var list<string>
     */
    public const ALL = [
        self::ROLE_ADMIN,
        self::ROLE_ORGANIZER,
        self::ROLE_PARTICIPANT,
    ];
}
