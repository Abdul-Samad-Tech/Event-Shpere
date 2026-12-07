<?php

namespace App\Types;

readonly class StreakSnapshot
{
    public function __construct(
        public int $days,
        public string $label,
    ) {}
}
