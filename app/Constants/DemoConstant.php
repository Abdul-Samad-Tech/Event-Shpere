<?php

namespace App\Constants;

final class DemoConstant
{
    public const COMMAND = 'demo:reset';

    public const SLUG_PREFIX = 'demo-';

    public const EMAIL_DOMAIN = '@demo.eventsphere.test';

    public const PASSWORD = 'password';

    public const ORGANIZER_EMAIL = 'organizer@eventsphere.test';

    public const PARTICIPANT_EMAIL = 'participant@eventsphere.test';

    public const COVER_DIRECTORY = 'covers';

    /**
     * Landing-page demo entry points. Keys are stable slugs, values map to
     * the seeded role account that gets signed in.
     *
     * @var array<string, array{role: string, label: string, detail: string}>
     */
    public const PICKS = [
        'student' => [
            'role' => RoleConstant::ROLE_PARTICIPANT,
            'label' => 'Student',
            'detail' => 'Browse events, grab a seat, earn badges',
        ],
        'organizer' => [
            'role' => RoleConstant::ROLE_ORGANIZER,
            'label' => 'Organizer',
            'detail' => 'Run check-ins and watch seats fill live',
        ],
        'admin' => [
            'role' => RoleConstant::ROLE_ADMIN,
            'label' => 'Admin',
            'detail' => 'Approve events and manage the campus',
        ],
    ];

    public const LABEL_TRY_DEMO = 'Try the live demo';

    public const LABEL_TRY_DEMO_KICKER = 'No signup needed';

    public const LABEL_TRY_DEMO_LEDE = 'Jump into a seeded role and explore the real app with sample data. Nothing you do here touches real accounts.';
}
