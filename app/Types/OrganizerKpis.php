<?php

namespace App\Types;

readonly class OrganizerKpis
{
    /**
     * @param  list<array{id: string, title: string, body: string, action: string, actionLabel: string, meta: array<string, mixed>}>  $suggestions
     */
    public function __construct(
        public float $registrationVelocity,
        public string $registrationVelocityLabel,
        public float $fillRate,
        public string $fillRateLabel,
        public float $checkInRate,
        public string $checkInRateLabel,
        public string $sentimentTone,
        public string $sentimentLabel,
        public int $sentimentResponses,
        public array $suggestions,
    ) {}
}
