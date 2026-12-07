<?php

namespace App\Constants;

final class BroadcastConstant
{
    public const USER_CHANNEL = 'App.Models.User.{id}';

    public const EVENT_CHECKIN_CHANNEL = 'event.{eventId}.checkin';

    public const EVENT_ANNOUNCEMENT_CHANNEL = 'event.{eventId}.announcements';

    public static function eventChannel(int $eventId): string
    {
        return 'event.'.$eventId;
    }

    public static function userChannel(int $userId): string
    {
        return 'App.Models.User.'.$userId;
    }

    public static function announcementChannel(int $eventId): string
    {
        return self::eventChannel($eventId).'.announcements';
    }

    public static function checkInChannel(int $eventId): string
    {
        return self::eventChannel($eventId).'.checkin';
    }
}
