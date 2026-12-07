<?php

namespace App\Types;

readonly class CommandItem
{
    public function __construct(
        public string $kind,
        public string $label,
        public string $hint,
        public string $url,
    ) {}
}
