<?php

namespace App\Types;

readonly class AiPrompt
{
    public function __construct(
        public string $purpose,
        public string $instruction,
        public string $input,
    ) {}
}
