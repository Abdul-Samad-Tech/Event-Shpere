<?php

namespace App\Constants;

final class DoorOpsConstant
{
    public const WINDOW_MINUTES = 12;

    public const RATE_WINDOW_MINUTES = 5;

    public const CAPACITY_ALERT_PERCENT = 90;

    public const LOW_RATE_PER_MINUTE = 1.0;

    public const GATE_MAIN = 'main';

    public const GATE_NORTH = 'north';

    public const GATE_SOUTH = 'south';

    public const GATE_EAST = 'east';

    /**
     * @var list<string>
     */
    public const GATES = [
        self::GATE_MAIN,
        self::GATE_NORTH,
        self::GATE_SOUTH,
        self::GATE_EAST,
    ];

    public const LABEL_MAIN = 'Main gate';

    public const LABEL_NORTH = 'North gate';

    public const LABEL_SOUTH = 'South gate';

    public const LABEL_EAST = 'East gate';

    public const LABEL_OPS = 'Door desk';

    public const LABEL_CHART = 'Check-ins per minute';

    public const LABEL_RATE = 'Per minute';

    public const LABEL_QUEUE = 'Estimated queue';

    public const LABEL_QUEUE_IDLE = 'Waiting for the next scan';

    public const LABEL_GATES = 'Gates';

    public const LABEL_ALERTS = 'Alerts';

    public const LABEL_EXPORT = 'Export attendance';

    public const LABEL_SCAN = 'QR scanner';

    public const LABEL_CHECKINS = 'Check-ins';

    public const LABEL_LIVE_DOOR = 'Live door';

    public const LABEL_LIVE_CHECKINS = 'Live check-ins';

    public const LABEL_CHECKED_IN = 'Checked in';

    public const LABEL_NO_CHECKINS = 'No check-ins yet.';

    public const LABEL_UNKNOWN_ATTENDEE = 'Unknown';

    public const LABEL_EDIT = 'Edit';

    public const ALERT_CAPACITY = 'This event is at 90% capacity.';

    public const ALERT_LOW_RATE = 'Check-in rate is low while people are still waiting.';

    public const LABEL_FLASH_OK = 'Checked in';

    public const LABEL_FLASH_BAD = 'Not accepted';

    public const LABEL_SYNC_READY = 'Sync ready';

    public const LABEL_SYNC_WAITING = 'Sync waiting';

    public const LABEL_SYNC_DONE = 'Sync complete';

    public const LABEL_SYNC_FAILED = 'Sync failed';

    public const LABEL_GATE = 'Gate';

    public const GATE_STORAGE_PREFIX = 'eventsphere-gate-';

    /**
     * @return array<string, string>
     */
    public static function gateLabels(): array
    {
        return [
            self::GATE_MAIN => self::LABEL_MAIN,
            self::GATE_NORTH => self::LABEL_NORTH,
            self::GATE_SOUTH => self::LABEL_SOUTH,
            self::GATE_EAST => self::LABEL_EAST,
        ];
    }

    public static function gateLabel(?string $gate): string
    {
        return self::gateLabels()[$gate] ?? self::LABEL_MAIN;
    }

    public static function normalizeGate(?string $gate): string
    {
        return in_array($gate, self::GATES, true) ? $gate : self::GATE_MAIN;
    }

    public static function queueMinutes(int $minutes): string
    {
        return $minutes.' min';
    }
}
