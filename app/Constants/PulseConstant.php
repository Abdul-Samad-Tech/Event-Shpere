<?php

namespace App\Constants;

final class PulseConstant
{
    public const POLL_SECONDS = 5;

    public const TICK_MS = 1000;

    public const SECONDS_PER_MINUTE = 60;

    public const SECONDS_PER_HOUR = 3600;

    public const SECONDS_PER_DAY = 86400;

    public const STATUS_UPCOMING = 'upcoming';

    public const STATUS_LIVE = 'live';

    public const STATUS_ENDED = 'ended';

    public const LABEL_LIVE_PULSE = 'Live pulse';

    public const LABEL_LIVE_NOW = 'Live now';

    public const LABEL_ENDED = 'Ended';

    public const LABEL_SEATS_LEFT = 'Seats left';

    public const LABEL_COUNTDOWN = 'Countdown';

    public const LABEL_CHECKED_IN = 'Checked in';

    public const CONNECTION_CONNECTING = 'connecting';

    public const CONNECTION_LIVE = 'live';

    public const CONNECTION_POLLING = 'polling';

    public const LABEL_CONNECTING = 'Connecting';

    public const LABEL_SOCKET = 'Live';

    public const LABEL_POLLING = 'Polling';

    public const SOCKET_WAIT_MS = 4000;
}
