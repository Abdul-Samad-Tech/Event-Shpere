<?php

namespace App\Types;

final class CapacityAdvice
{
    public function __construct(
        public readonly int $suggestedCapacity,
        public readonly string $confidenceLabel,
        public readonly string $reason,
        public readonly int $sampleSize,
        public readonly ?float $noShowRate = null,
        public readonly int $overbookCapacity = 0,
    ) {}
}
