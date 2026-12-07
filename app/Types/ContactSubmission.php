<?php

namespace App\Types;

use App\Enums\ContactTopic;

final class ContactSubmission
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ContactTopic $topic,
        public readonly string $message,
        public readonly string $honeypot,
        public readonly ?int $userId,
    ) {
    }
}
