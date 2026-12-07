<?php

namespace App\Types;

final readonly class ShareMeta
{
    public function __construct(
        public string $title,
        public string $description,
        public string $url,
        public string $image,
    ) {}
}
