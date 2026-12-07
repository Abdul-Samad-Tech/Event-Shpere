<?php

namespace App\Constants;

final class ProductTourConstant
{
    /**
     * localStorage key suffixes, prefixed per role.
     */
    public const STORAGE_PREFIX = 'es-tour-';

    public const KEY_DISMISSED = 'dismissed';

    public const KEY_SEEN = 'seen';

    public const KEY_SKIP = 'skip';

    /**
     * Five tooltip steps per role. `target` is a CSS selector; `|` separates
     * fallbacks and the first visible match wins. An empty target centers
     * the card on screen.
     *
     * @return list<array{target: string, title: string, body: string}>
     */
    public static function steps(string $role): array
    {
        return match ($role) {
            RoleConstant::ROLE_ADMIN => self::ADMIN,
            RoleConstant::ROLE_ORGANIZER => self::ORGANIZER,
            default => self::PARTICIPANT,
        };
    }

    /**
     * @var list<array{target: string, title: string, body: string}>
     */
    private const PARTICIPANT = [
        [
            'target' => '#es-next-pass',
            'title' => 'Your event pass',
            'body' => 'This is your QR pass for the next event. Flash it at the door for instant check-in — no printing needed.',
        ],
        [
            'target' => '#es-schedule',
            'title' => 'Your schedule',
            'body' => 'Every event you have registered for lives here, with countdowns and seat info in one place.',
        ],
        [
            'target' => '[data-tour="quests"]',
            'title' => 'Quests & rewards',
            'body' => 'Complete quests at events to earn points, climb the leaderboard, and unlock badges.',
        ],
        [
            'target' => '[data-tour="certs"]',
            'title' => 'Certificates',
            'body' => 'Finished events issue downloadable certificates. Keep them here and verify them anytime.',
        ],
        [
            'target' => '[data-tour="tabs"]|.es-site-nav',
            'title' => 'Find your way',
            'body' => 'The tabs jump between home, events, your schedule, pass, and profile. That is everything — enjoy the event!',
        ],
    ];

    /**
     * @var list<array{target: string, title: string, body: string}>
     */
    private const ORGANIZER = [
        [
            'target' => '[data-tour="header"]',
            'title' => 'Your command center',
            'body' => 'This dashboard greets you and keeps your most important numbers one glance away.',
        ],
        [
            'target' => '[data-tour="ops"]',
            'title' => 'Door operations',
            'body' => 'Track checked-in guests live and jump straight to the QR scanner on event day.',
        ],
        [
            'target' => '[data-tour="insights"]',
            'title' => 'Live insights',
            'body' => 'Registration fill rate, check-in pace, and feedback sentiment update as your event runs.',
        ],
        [
            'target' => '[data-tour="events"]',
            'title' => 'Your events',
            'body' => 'Every event you run is listed here. Edit details, open the scanner, or review check-ins.',
        ],
        [
            'target' => '[data-tour="create"]',
            'title' => 'Create an event',
            'body' => 'Hit Create event to publish a new one — set the venue, schedule sessions, and go live in minutes.',
        ],
    ];

    /**
     * @var list<array{target: string, title: string, body: string}>
     */
    private const ADMIN = [
        [
            'target' => '',
            'title' => 'Welcome to the admin panel',
            'body' => 'This is the campus control room. A quick tour of the essentials — it takes ten seconds.',
        ],
        [
            'target' => '.fi-sidebar',
            'title' => 'Navigation',
            'body' => 'Every admin section lives in this sidebar: events, users, approvals, and settings.',
        ],
        [
            'target' => '.fi-main',
            'title' => 'Dashboard widgets',
            'body' => 'Stats and charts here summarize registrations, check-ins, and platform health at a glance.',
        ],
        [
            'target' => '.fi-global-search, .fi-topbar, header',
            'title' => 'Search & account',
            'body' => 'Use global search to jump anywhere, and this menu for your account and panel settings.',
        ],
        [
            'target' => '.fi-sidebar',
            'title' => 'You are all set',
            'body' => 'Approve pending events, manage roles, and keep an eye on campus activity. Enjoy exploring!',
        ],
    ];
}
