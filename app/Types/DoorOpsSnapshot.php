<?php

namespace App\Types;

readonly class DoorOpsSnapshot
{
    /**
     * @param  list<string>  $labels
     * @param  list<int>  $counts
     * @param  list<array{id: string, label: string, count: int}>  $gates
     * @param  list<string>  $alerts
     */
    public function __construct(
        public array $labels,
        public array $counts,
        public float $ratePerMinute,
        public string $queueLabel,
        public array $gates,
        public array $alerts,
        public int $checkedIn,
        public int $waiting,
        public int $capacity,
    ) {}
}
