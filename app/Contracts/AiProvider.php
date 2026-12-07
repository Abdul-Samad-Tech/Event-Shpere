<?php

namespace App\Contracts;

use App\Types\AiPrompt;

interface AiProvider
{
    public function complete(AiPrompt $prompt): string;
}
