<?php

namespace App\Types;

readonly class EventCopilot
{
    /**
     * @param  list<string>  $hashtags
     */
    public function __construct(
        public string $tagline,
        public string $description,
        public string $whatsappCaption,
        public array $hashtags,
        public string $descriptionUrdu,
    ) {}
}
