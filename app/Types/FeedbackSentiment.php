<?php

namespace App\Types;

readonly class FeedbackSentiment
{
    public function __construct(
        public string $summary,
        public string $tone,
        public int $responses,
    ) {}
}
