<?php

namespace Tests\Support;

use App\Contracts\AiProvider;
use App\Types\AiPrompt;

class FakeAiProvider implements AiProvider
{
    public int $calls = 0;

    /**
     * @var list<AiPrompt>
     */
    public array $prompts = [];

    public function complete(AiPrompt $prompt): string
    {
        $this->calls++;
        $this->prompts[] = $prompt;

        return 'Assistant '.$prompt->purpose;
    }
}
