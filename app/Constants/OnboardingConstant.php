<?php

namespace App\Constants;

final class OnboardingConstant
{
    public const STEP_INTERESTS = 1;

    public const STEP_TIME = 2;

    public const STEP_CONFIRM = 3;

    public const STEP_COUNT = 3;

    public const LABEL_TITLE = 'Welcome aboard';

    public const LABEL_SKIP = 'Skip for now';

    public const LABEL_NEXT = 'Continue';

    public const LABEL_BACK = 'Back';

    public const LABEL_FINISH = 'Save and open my dashboard';

    public const LABEL_INTERESTS = 'What do you want to see?';

    public const LABEL_INTERESTS_LEDE = 'Pick the kinds of gatherings you care about. You can choose more than one.';

    public const LABEL_TIME = 'When do you usually go?';

    public const LABEL_TIME_LEDE = 'We will lean toward events in that part of the day.';

    public const LABEL_CONFIRM = 'You are set';

    public const LABEL_CONFIRM_LEDE = 'These preferences shape the events we suggest.';

    public const LABEL_NONE = 'No interests picked yet.';

    public const LABEL_ANY_TIME = 'Any time of day';

    public static function greeting(string $name): string
    {
        $first = trim(strtok($name, ' ') ?: $name);

        return __('Hello, :name', ['name' => $first]);
    }
}
