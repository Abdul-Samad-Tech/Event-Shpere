<?php

namespace App\Constants;

final class QrConstant
{
    public const PAYLOAD_PREFIX = 'ES1';

    public const ROTATION_SECONDS = 15;

    public const WINDOW_SKEW = 1;

    public const TOKEN_LENGTH = 16;

    public const LABEL_ROTATING = 'Live rotating QR';

    public const LABEL_SECONDS_LEFT = 'Refreshes in';

    public const LABEL_SCREENSHOT_HINT = 'This code changes every few seconds so screenshots expire.';

    public const LABEL_OFFLINE_READY = 'Offline roster cached — Tap & Go is armed.';

    public const LABEL_OFFLINE_PENDING = 'Queued offline. Will sync when the campus network returns.';

    public const LABEL_ONLINE = 'Online';

    public const LABEL_OFFLINE = 'Offline';

    public const LABEL_TAP_REVEAL = 'Tap to reveal your live pass';

    public const LABEL_READY = 'Ready for check-in';

    public const LABEL_CHECKED_IN = 'Checked in';

    public const LABEL_GATE_PASS = 'Campus gate pass';

    public const LABEL_FLIP_HINT = 'Tap the pass to flip';

    public const LABEL_HOLDER = 'Attendee';

    public const LABEL_MODAL_HINT = 'Present this live pass at the door. The code rotates so screenshots expire.';

    public const LABEL_QR_EMPTY = 'This user has no active event registrations with a check-in QR yet.';
}
