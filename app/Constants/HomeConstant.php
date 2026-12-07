<?php

namespace App\Constants;

final class HomeConstant
{
    public const CAROUSEL_LIMIT = 8;

    public const TESTIMONIAL_LIMIT = 8;

    public const SOCIETY_LIMIT = 4;

    public const LEADER_LIMIT = 4;

    public const CACHE_KEY = 'home:payload:v1';

    public const CACHE_TTL = 60;

    public const TAB_LIVE = 'live';

    public const TAB_UPCOMING = 'upcoming';

    public const LABEL_KICKER = 'Campus command center';

    public const LABEL_HAPPENING = 'Happening now';

    public const LABEL_UPCOMING = 'Upcoming';

    public const LABEL_STAT_EVENTS = 'Events';

    public const LABEL_STAT_REGISTRATIONS = 'Registrations';

    public const LABEL_STAT_CHECKINS = 'Check-ins';

    public const LABEL_EXPLORE = 'Explore events';

    public const LABEL_SIGN_IN = 'Sign in';

    public const LABEL_PARTICIPANT = 'Participant';

    public const LABEL_ORGANIZER = 'Organizer';

    public const LABEL_OPEN_DASHBOARD = 'Open your dashboard';

    public const LABEL_CREATE_ACCOUNT = 'Create a participant account';

    public const LABEL_CREATE_EVENT = 'Create an event';

    public const LABEL_SIGN_IN_HOST = 'Sign in to host';

    public const LABEL_CREATE_HOST = 'Create a host account';

    public const LABEL_IN_SESSION = 'In session until';

    public const LABEL_TALK_TO_CAMPUS = 'Talk to campus';

    public const LABEL_HOW = 'How it works';

    public const ANCHOR_ABOUT = 'home-about';

    public const LABEL_ABOUT_KICKER = 'About EventSphere';

    public const LABEL_ABOUT_TITLE = 'Campus life, designed as a single evening.';

    public const LABEL_ABOUT_LEDE = 'EventSphere is the college command center for societies, organizers, and students — from the first listing to a verified certificate.';

    public const LABEL_ABOUT_BODY = 'Browse approved events, claim a seat, walk in with a rotating pass, and leave with proof you were there. Organizers run the door, the waitlist, and the recap without a stack of spreadsheets.';

    public const LABEL_ABOUT_CTA = 'See campus events';

    public const LABEL_ABOUT_IMAGE_ALT = 'Students gathered for a campus event under stage lighting';

    public const ABOUT_IMAGE = 'images/brand/hero-concert.jpg';

    public const LABEL_ABOUT_FACT_ONE_TITLE = 'Live seats';

    public const LABEL_ABOUT_FACT_ONE_BODY = 'Capacity, waitlists, and check-ins update as people walk through the door.';

    public const LABEL_ABOUT_FACT_TWO_TITLE = 'Trusted passes';

    public const LABEL_ABOUT_FACT_TWO_BODY = 'Tickets rotate on the phone so a screenshot cannot be shared at the gate.';

    public const LABEL_ABOUT_FACT_THREE_TITLE = 'Proof of presence';

    public const LABEL_ABOUT_FACT_THREE_BODY = 'Attendance becomes a certificate you can download and anyone can verify.';

    public const LABEL_SOCIETIES = 'Top societies';

    public const LABEL_EMPTY_SOCIETIES = 'No society has published an event yet.';

    public const LABEL_EMPTY_LEADERS = 'No scores on the board yet.';

    public const LABEL_HOSTED = 'events';

    public const LABEL_SEE_ALL = 'See all';

    public const LABEL_EMPTY_LIVE = 'Nothing is in session right now.';

    public const LABEL_EMPTY_UPCOMING = 'No upcoming events have been approved yet.';

    public const LABEL_PREVIOUS = 'Previous events';

    public const LABEL_NEXT = 'Next events';

    public const LABEL_PREVIOUS_VOICES = 'Previous testimonials';

    public const LABEL_NEXT_VOICES = 'Next testimonials';

    public const LABEL_SKIP = 'Skip to content';

    public const LABEL_HERO_KICKER = 'College Event Management System';

    public const LABEL_HERO_LINE = 'Create Moments.';

    public const LABEL_HERO_ACCENT = 'Make Memories.';

    public const LABEL_HERO_LEDE = 'Discover, Register and Be a Part of the Most Exciting Events on Campus.';

    public const LABEL_HERO_EXPLORE = 'Explore events';

    public const LABEL_POINT_EVENTS = 'Upcoming Events';

    public const LABEL_POINT_COMMUNITY = 'Connect with Community';

    public const LABEL_POINT_MORE = 'Experience More';

    public const LABEL_STRIP_NOW = 'events happening now';

    public const LABEL_STRIP_SEATS = 'seats claimed';

    public const LABEL_DEMO_TAG = 'Sample';

    public const LABEL_DEMO_TITLE_ONE = 'Robotics Workshop';

    public const LABEL_DEMO_TITLE_TWO = 'Open Mic Night';

    public const LABEL_DEMO_TITLE_THREE = 'Design Sprint';

    public const LABEL_DEMO_DATE = 'Sat, Feb 14 · 6:00 PM';

    public const LABEL_DEMO_VENUE = 'Main Auditorium';

    /**
     * @return list<string>
     */
    public static function demoCardTitles(): array
    {
        return [
            self::LABEL_DEMO_TITLE_ONE,
            self::LABEL_DEMO_TITLE_TWO,
            self::LABEL_DEMO_TITLE_THREE,
        ];
    }

    /**
     * @return list<array{index: string, title: string, body: string}>
     */
    public static function aboutFacts(): array
    {
        return [
            [
                'index' => '01',
                'title' => __(self::LABEL_ABOUT_FACT_ONE_TITLE),
                'body' => __(self::LABEL_ABOUT_FACT_ONE_BODY),
            ],
            [
                'index' => '02',
                'title' => __(self::LABEL_ABOUT_FACT_TWO_TITLE),
                'body' => __(self::LABEL_ABOUT_FACT_TWO_BODY),
            ],
            [
                'index' => '03',
                'title' => __(self::LABEL_ABOUT_FACT_THREE_TITLE),
                'body' => __(self::LABEL_ABOUT_FACT_THREE_BODY),
            ],
        ];
    }

    public static function steps(): array
    {
        return [
            [
                'index' => '01',
                'title' => __('Register'),
                'body' => __('Claim a seat. A full room puts you on the waitlist until one opens.'),
            ],
            [
                'index' => '02',
                'title' => __('Pass'),
                'body' => __('Your ticket lives on your phone and rotates so a screenshot cannot be shared.'),
            ],
            [
                'index' => '03',
                'title' => __('Check in'),
                'body' => __('The door scans the pass, even when the hall wifi drops.'),
            ],
            [
                'index' => '04',
                'title' => __('Certificate'),
                'body' => __('Attendance turns into a certificate you can download and verify.'),
            ],
        ];
    }
}
