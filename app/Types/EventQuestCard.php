<?php

namespace App\Types;

final class EventQuestCard
{
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly string $title,
        public readonly string $hint,
        public readonly int $points,
        public readonly bool $completed,
    ) {
    }
}
