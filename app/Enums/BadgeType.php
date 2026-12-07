<?php

namespace App\Enums;

enum BadgeType: string
{
    case BronzeAttendee = 'bronze_attendee';
    case SilverAttendee = 'silver_attendee';
    case GoldAttendee = 'gold_attendee';
    case FeedbackChampion = 'feedback_champion';
    case EarlyBird = 'early_bird';

    public function label(): string
    {
        return match ($this) {
            self::BronzeAttendee => __('Bronze attendee'),
            self::SilverAttendee => __('Silver attendee'),
            self::GoldAttendee => __('Gold attendee'),
            self::FeedbackChampion => __('Feedback champion'),
            self::EarlyBird => __('Early bird'),
        };
    }
}
