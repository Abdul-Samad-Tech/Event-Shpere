<?php

namespace App\Constants;

final class LocaleConstant
{
    public const EN = 'en';

    public const UR = 'ur';

    public const COOKIE = 'es_locale';

    public const COOKIE_MINUTES = 525600;

    public const LABEL_LANGUAGE = 'Language';

    public const LABEL_ENGLISH = 'English';

    public const LABEL_URDU = 'اردو';

    /**
     * @var list<string>
     */
    public const LOCALES = [
        self::EN,
        self::UR,
    ];

    /**
     * @var list<string>
     */
    public const RTL = [
        self::UR,
    ];
}
