<?php

namespace App\Constants;

final class DesignLabConstant
{
    public const LABEL_TITLE = 'Design lab';

    public const LABEL_LEDE = 'Three readings of the same screen. This page is local only and does not change the live site.';

    public const LABEL_FOUNDATION = 'Bento foundation';

    public const LABEL_FOUNDATION_NOTE = 'One column under 640px, six columns from there, and twelve columns from the large breakpoint. Content cards stay raised or quiet.';

    public const LABEL_QUIET = 'Quiet Bento';

    public const LABEL_GLASS = 'Glass Bento';

    public const LABEL_TACTILE = 'Glass + Tactile';

    public const LABEL_THEME = 'Theme';

    public const LABEL_LIGHT = 'Light';

    public const LABEL_DARK = 'Dark';

    public const LABEL_FILL = 'Hall fill';

    public const LABEL_SEATS = 'Seats left';

    public const LABEL_CHECKED = 'Checked in';

    public const LABEL_QUEUE = 'Queue';

    public const LABEL_PASS = 'Your pass';

    public const LABEL_ADMIT = 'Admit one';

    public const LABEL_EVENTS = 'Events';

    public const SAMPLE_NAME = 'Ayesha Rahman';

    public const SAMPLE_SEAT = 'A12';

    public const SAMPLE_CODE = 'DEMO-204';

    public const STAT_SEATS = '18';

    public const STAT_CHECKED = '42';

    public const STAT_QUEUE = '6 min';

    /**
     * @var list<array{id: string, label: string, note: string}>
     */
    public const VARIANTS = [
        [
            'id' => 'quiet',
            'label' => self::LABEL_QUIET,
            'note' => 'Flat cards, hairline borders, soft shadows.',
        ],
        [
            'id' => 'glass',
            'label' => self::LABEL_GLASS,
            'note' => 'Frosted surfaces, white hairlines, an inner highlight.',
        ],
        [
            'id' => 'tactile',
            'label' => self::LABEL_TACTILE,
            'note' => 'Glass, plus a physical switch, a dial, a perforated pass, and one liquid accent.',
        ],
    ];

    /**
     * @var list<array{title: string, when: string, venue: string, wide: bool}>
     */
    public const EVENTS = [
        [
            'title' => 'Campus Lab Night',
            'when' => 'Tonight · 7:00 PM',
            'venue' => 'Innovation Lab',
            'wide' => true,
        ],
        [
            'title' => 'Courtyard Recital',
            'when' => 'Fri · 6:30 PM',
            'venue' => 'East Courtyard',
            'wide' => false,
        ],
        [
            'title' => 'House Finals',
            'when' => 'Sun · 12:00 PM',
            'venue' => 'Sports Complex',
            'wide' => false,
        ],
    ];
}
