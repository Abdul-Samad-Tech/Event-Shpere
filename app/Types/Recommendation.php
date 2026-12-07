<?php

namespace App\Types;

use App\Models\Event;

final class Recommendation
{
    public function __construct(
        public readonly Event $event,
        public readonly string $reason,
    ) {}
}
