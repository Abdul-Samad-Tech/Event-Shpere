<?php

namespace App\Constants;

final class RecommendationConstant
{
    public const LIMIT = 6;

    public const TREND_DAYS = 7;

    public const TREND_MIN = 3;

    public const LABEL_WHY = 'Why recommended';

    public const BUCKET_MORNING = 'morning';

    public const BUCKET_AFTERNOON = 'afternoon';

    public const BUCKET_EVENING = 'evening';

    public const BUCKET_NIGHT = 'night';

    public const REASON_SOON = 'It is coming up soon.';

    public const REASON_TREND = 'Registrations for this one are picking up.';

    public const REASON_INTEREST = 'It matches an interest you picked.';

    public const INTEREST_WEIGHT = 4;

    public const SOCIETY_WEIGHT = 25;

    public const REASON_SOCIETY = 'It is from a society you follow.';

    /**
     * @var array<string, string>
     */
    public const BUCKET_LABELS = [
        self::BUCKET_MORNING => 'Morning',
        self::BUCKET_AFTERNOON => 'Afternoon',
        self::BUCKET_EVENING => 'Evening',
        self::BUCKET_NIGHT => 'Night',
    ];
}
