<?php

namespace App\Constants;

final class GamificationConstant
{
    public const POINTS_REGISTER = 10;

    public const POINTS_ATTEND = 50;

    public const POINTS_FEEDBACK = 20;

    public const POINTS_QUEST_CLAIM_SEAT = 15;

    public const POINTS_QUEST_TAP_GO = 25;

    public const POINTS_QUEST_EXPLORE_MAP = 20;

    public const POINTS_QUEST_RAPID_FEEDBACK = 30;

    public const BADGE_BRONZE_ATTENDEE_THRESHOLD = 1;

    public const BADGE_SILVER_ATTENDEE_THRESHOLD = 5;

    public const BADGE_GOLD_ATTENDEE_THRESHOLD = 10;

    public const BADGE_FEEDBACK_CHAMPION_THRESHOLD = 5;

    public const BADGE_EARLY_BIRD_THRESHOLD = 1;

    /**
     * Points required to reach each level. The next key is the ceiling.
     *
     * @var array<int, int>
     */
    public const LEVEL_FLOORS = [
        1 => 0,
        2 => 50,
        3 => 150,
        4 => 400,
        5 => 800,
    ];

    /**
     * @var array<int, string>
     */
    public const LEVEL_NAMES = [
        1 => 'Newcomer',
        2 => 'Regular',
        3 => 'Insider',
        4 => 'Champion',
        5 => 'Legend',
    ];

    public const LABEL_KICKER = 'Gamification';

    public const LABEL_TOP_SCORE = 'Top score';

    public const LABEL_LEDE = 'Top campus participants by points — updated live from the database.';

    public const LABEL_EMPTY = 'No participants yet';

    public const LABEL_EMPTY_BODY = 'Participate in campus events to climb the leaderboard.';

    public const LABEL_TOP_LEVEL = 'Top level';

    public const LABEL_POINTS_TO_NEXT = 'points to the next level';

    public const LABEL_STREAK = 'Attendance streak';
}
