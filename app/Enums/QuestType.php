<?php

namespace App\Enums;

enum QuestType: string
{
    case ClaimSeat = 'claim_seat';
    case TapGo = 'tap_go_checkin';
    case ExploreMap = 'explore_map';
    case RapidFeedback = 'rapid_feedback';
}
