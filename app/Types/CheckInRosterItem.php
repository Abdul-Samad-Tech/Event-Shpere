<?php

namespace App\Types;

final class CheckInRosterItem
{
    public function __construct(
        public readonly int $attendanceId,
        public readonly string $displayName,
        public readonly string $secret,
        public readonly bool $checkedIn,
        public readonly ?int $teamId = null,
    ) {
    }

    /**
     * @return array{attendanceId: int, displayName: string, secret: string, checkedIn: bool, teamId: ?int}
     */
    public function toArray(): array
    {
        return [
            'attendanceId' => $this->attendanceId,
            'displayName' => $this->displayName,
            'secret' => $this->secret,
            'checkedIn' => $this->checkedIn,
            'teamId' => $this->teamId,
        ];
    }
}
