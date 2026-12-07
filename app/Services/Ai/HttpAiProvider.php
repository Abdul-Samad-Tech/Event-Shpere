<?php

namespace App\Services\Ai;

use App\Constants\AiConstant;
use App\Contracts\AiProvider;
use App\Types\AiPrompt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpAiProvider implements AiProvider
{
    public function __construct(
        private readonly string $key,
        private readonly string $url,
        private readonly string $model,
    ) {}

    public function complete(AiPrompt $prompt): string
    {
        $response = Http::withToken($this->key)
            ->acceptJson()
            ->timeout(15)
            ->post($this->url, [
                'model' => $this->model,
                'temperature' => 0.4,
                'messages' => [
                    ['role' => 'system', 'content' => $prompt->instruction],
                    ['role' => 'user', 'content' => $prompt->input],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(AiConstant::MESSAGE_UNAVAILABLE);
        }

        $text = $response->json('choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException(AiConstant::MESSAGE_UNAVAILABLE);
        }

        return trim($text);
    }
}
