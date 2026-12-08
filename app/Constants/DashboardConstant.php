<?php

namespace App\Constants;

final class DashboardConstant
{
    public const LABEL_POINTS = 'Points';

    public const LABEL_NEXT_PASS = 'Your next pass';

    public const LABEL_NEXT_EVENT = 'Next event';

    public const LABEL_NO_PASS = 'No upcoming pass yet. Register for an event and it will show here.';

    public const LABEL_LEVEL_PROGRESS = 'Level progress';

    public const LABEL_STREAK = 'Attendance streak';

    public const LABEL_STREAK_EMPTY = 'Check in at an event to start a streak.';

    public const LABEL_BADGE_UNLOCKED = 'Badge unlocked';

    public const LABEL_BADGE_DISMISS = 'Nice';

    public const LABEL_FROM_SOCIETIES = 'From societies you follow';

    public const LABEL_FROM_SOCIETIES_EMPTY = 'The societies you follow have nothing coming up.';

    public const LABEL_QUESTS = 'Quests';

    public const LABEL_QUESTS_EMPTY = 'Register for an upcoming event to unlock quests.';

    public const LABEL_CERTIFICATES = 'Certificates';

    public const LABEL_CERTIFICATES_EMPTY = 'Certificates appear here after you check in.';

    public const LABEL_RECOMMENDED = 'Recommended for you';

    public const LABEL_RECOMMENDED_EMPTY = 'No recommendations yet — register for an event to personalize suggestions.';

    public const LABEL_ORGANIZER = 'Organizer dashboard';

    public const LABEL_ORGANIZER_LEDE = 'Live seats, capacity advice, and one-click reminders.';

    public const LABEL_KPI_VELOCITY = 'Registration velocity';

    public const LABEL_KPI_FILL = 'Fill rate';

    public const LABEL_KPI_CHECKIN = 'Check-in rate';

    public const LABEL_KPI_SENTIMENT = 'Feedback sentiment';

    public const LABEL_SUGGESTIONS = 'Smart suggestions';

    public const LABEL_NO_SUGGESTIONS = 'No capacity tips yet for this event.';

    public const LABEL_APPLY_CAPACITY = 'Apply suggested capacity';

    public const LABEL_APPLY_OVERBOOK = 'Apply overbook capacity';

    public const LABEL_REMIND_UNOPENED = 'Send reminder to registered users who have not opened their pass';

    public const LABEL_REMIND_SENT = 'Reminder queued for people who have not opened their pass.';

    public const LABEL_CAPACITY_APPLIED = 'Capacity updated.';

    public const LABEL_MY_EVENTS = 'My events';

    public const LABEL_MY_REGISTRATIONS = 'My registrations';

    public const LABEL_REGISTRATIONS_14D = 'Registrations · last 14 days';

    public const LABEL_REGISTRATION_TREND = 'Registrations per day over the last 14 days';

    public const LABEL_PROFILE_CHECKLIST = 'Profile checklist';

    public const LABEL_PROFILE_COMPLETE = 'Profile complete';

    public const LABEL_PROFILE_PROGRESS = 'Profile completion';

    public const LABEL_CHECK_INTERESTS = 'Pick your interests';

    public const LABEL_CHECK_BUCKET = 'Choose a preferred time';

    public const LABEL_CHECK_PHOTO = 'Add a profile photo';

    public const LABEL_CHECK_VERIFIED = 'Verify your email';

    public const LABEL_CHECK_ATTENDANCE = 'Opt in to show attendance';

    public const LABEL_NO_REGISTRATIONS = 'No registrations yet';

    public const LABEL_NO_REGISTRATIONS_HELP = 'Browse campus events and claim your seat to get started.';

    public const LABEL_BROWSE_EVENTS = 'Browse events';

    public const LABEL_BADGES = 'Badges';

    public const LABEL_BADGES_EMPTY = 'Earn badges by attending events and leaving feedback.';

    public const LABEL_DOWNLOAD_CERTIFICATE = 'Download certificate';

    public const LABEL_DOWNLOAD = 'Download';

    public const LABEL_PRINT = 'Print';

    public const LABEL_LINKEDIN = 'Add to LinkedIn';

    public const LABEL_RESPONSES = 'responses';

    public const LABEL_KICKER_CAMPUS = 'Your campus';

    public const LABEL_PARTICIPANT_LEDE = 'Your registrations, recommendations, and rewards.';

    public const LABEL_NO_EVENTS = 'No events yet';

    public const LABEL_NO_EVENTS_HELP = 'Create your first campus event and submit it for approval.';

    public const LABEL_COUNTDOWN = 'Countdown';

    public const LABEL_SENTIMENT_EMPTY = 'No feedback yet';

    public const LABEL_REMIND_ACTION = 'Send reminder';

    public static function streakDays(int $days): string
    {
        return $days === 1 ? '1 day' : $days.' days';
    }

    public static function velocityLabel(float $perDay): string
    {
        return number_format($perDay, $perDay >= 10 ? 0 : 1).' / day';
    }

    public static function percentLabel(float $rate): string
    {
        return (int) round(max(0, min(1, $rate)) * 100).'%';
    }

    public static function unopenedPassBody(int $count): string
    {
        return $count === 1
            ? '1 registered person has not opened their gate pass yet.'
            : $count.' registered people have not opened their gate pass yet.';
    }

    public static function sentimentLabel(string $tone, ?float $average): string
    {
        if ($average === null) {
            return self::LABEL_SENTIMENT_EMPTY;
        }

        return ucfirst($tone).' · '.number_format($average, 1).'/5';
    }
}
