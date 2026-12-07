<?php

namespace App\Support;

use App\Constants\TimeConstant;
use Carbon\CarbonInterface;
use DateTimeZone;
use Throwable;

final class DisplayTime
{
    public static function timezone(): string
    {
        $cookieName = (string) config('time.cookie', TimeConstant::COOKIE);
        $cookie = request()->cookie($cookieName);

        if (is_string($cookie) && self::isValid($cookie)) {
            return $cookie;
        }

        $configured = (string) config('time.viewer_timezone', TimeConstant::DEFAULT_TIMEZONE);

        return self::isValid($configured) ? $configured : TimeConstant::DEFAULT_TIMEZONE;
    }

    public static function convert(?CarbonInterface $time): ?CarbonInterface
    {
        if ($time === null) {
            return null;
        }

        return $time->copy()->timezone(self::timezone());
    }

    public static function format(?CarbonInterface $time, string $format): string
    {
        return self::convert($time)?->format($format) ?? '';
    }

    public static function abbreviation(?CarbonInterface $time = null): string
    {
        $moment = $time instanceof CarbonInterface
            ? self::convert($time)
            : now()->timezone(self::timezone());

        return $moment?->format('T') ?? '';
    }

    public static function relative(?CarbonInterface $time): string
    {
        $moment = self::convert($time);

        if ($moment === null) {
            return '';
        }

        $absolute = $moment->diffForHumans([
            'syntax' => CarbonInterface::DIFF_ABSOLUTE,
            'parts' => 1,
        ]);

        if ($moment->greaterThan(now()->addMinute())) {
            return 'in '.$absolute;
        }

        if ($moment->lessThan(now()->subMinute())) {
            return $absolute.' ago';
        }

        return 'just now';
    }

    private static function isValid(string $timezone): bool
    {
        try {
            new DateTimeZone($timezone);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
