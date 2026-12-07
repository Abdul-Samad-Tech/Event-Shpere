<?php

namespace App\Constants;

final class FeedbackConstant
{
    public const LABEL_KICKER = 'Your voice';

    public const LABEL_PROMPT = 'Tap how it felt — then add a note if you want.';

    public const LABEL_EXPAND = 'Add a comment (optional)';

    public const LABEL_SUBMIT = 'Submit feedback';

    public const LABEL_SUBMITTING = 'Submitting…';

    public const LABEL_ENDED_ONLY = 'Feedback opens once the event has ended.';

    public const LABEL_THANKS = 'Thanks for your feedback!';

    public const LABEL_SIGN_IN = 'Sign in and register for this event to share feedback.';

    public const LABEL_ALREADY = 'You already submitted feedback for this event.';

    public const LABEL_WAITLIST = 'You’re on the waitlist. Feedback opens when your seat is confirmed.';

    public const LABEL_REGISTER_FIRST = 'Register for this event to leave feedback after it ends.';

    public const LABEL_COMMENT = 'Comment';

    public const LABEL_COMMENT_PLACEHOLDER = 'What did you enjoy? What could be better?';

    /**
     * @return array<int, string>
     */
    public static function emojis(): array
    {
        return [
            1 => '😞',
            2 => '😕',
            3 => '😐',
            4 => '🙂',
            5 => '🤩',
        ];
    }

    public static function emojiLabel(int $rating): string
    {
        return match ($rating) {
            1 => 'Rough',
            2 => 'Okay-ish',
            3 => 'Fine',
            4 => 'Good',
            5 => 'Loved it',
            default => 'Rate',
        };
    }
}
