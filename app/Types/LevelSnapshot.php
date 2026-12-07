<?php

namespace App\Types;

final readonly class LevelSnapshot
{
    public function __construct(
        public int $level,
        public string $label,
        public int $points,
        public int $floor,
        public int $ceiling,
        public int $percent,
    ) {}
}
