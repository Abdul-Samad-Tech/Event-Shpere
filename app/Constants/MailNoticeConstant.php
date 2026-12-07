<?php

namespace App\Constants;

final class MailNoticeConstant
{
    public const SUBJECT_CONFIRMED = 'Registration confirmed';

    public const KICKER_CONFIRMED = 'Your seat';

    public const GREETING_CONFIRMED = 'You are registered';

    public const LINE_CONFIRMED = 'Your seat is saved. Bring your pass to the door.';

    public const SUBJECT_REMINDER_PREFIX = 'Reminder: ';

    public const KICKER_REMINDER = 'Coming up';

    public const GREETING_REMINDER = 'Event reminder';

    public const LINE_REMINDER = 'This gathering is coming up soon.';

    public const KICKER_PASS = 'Your pass';

    public const GREETING_PASS = 'Open your gate pass';

    public const LINE_PASS = 'Your seat is saved. Open your rotating pass before you arrive.';

    public const ACTION_PASS = 'Open my pass';

    public const SUBJECT_CLAIM_PREFIX = 'A seat opened for ';

    public const KICKER_CLAIM = 'Waitlist';

    public const GREETING_CLAIM = 'A seat is held for you';

    public const ACTION_VIEW = 'View event';

    public const ACTION_CLAIM = 'Claim your seat';
}
