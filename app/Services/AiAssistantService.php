<?php

namespace App\Services;

use App\Constants\AiConstant;
use App\Contracts\AiProvider;
use App\Exceptions\AiRateLimitedException;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Feedback;
use App\Services\Ai\LocalAiProvider;
use App\Support\DisplayTime;
use App\Types\AiPrompt;
use App\Types\EventCopilot;
use App\Types\FeedbackSentiment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class AiAssistantService
{
    public function __construct(
        private readonly AiProvider $provider,
        private readonly LocalAiProvider $local,
    ) {}

    public function generateDescription(string $title, string $category): string
    {
        $input = 'Title: '.$this->plain($title, AiConstant::PROMPT_TITLE_LIMIT)."\n"
            .'Category: '.$this->plain($category, AiConstant::PROMPT_CATEGORY_LIMIT);

        return $this->complete(new AiPrompt(
            AiConstant::PURPOSE_DESCRIPTION,
            AiConstant::INSTRUCTION_DESCRIPTION,
            $input,
        ));
    }

    public function summarizeFeedback(Event $event): FeedbackSentiment
    {
        $rows = $event->feedback()
            ->latest('id')
            ->limit(AiConstant::PROMPT_COMMENTS_MAX)
            ->get(['rating', 'comment']);

        if ($rows->isEmpty()) {
            return new FeedbackSentiment(AiConstant::MESSAGE_NO_FEEDBACK, AiConstant::TONE_NONE, 0);
        }

        $average = round((float) $rows->avg('rating'), 1);
        $notes = $rows->map(function (Feedback $row): string {
            $line = 'rating '.(int) $row->rating;
            $comment = $this->plain((string) $row->comment, AiConstant::PROMPT_COMMENT_LIMIT);

            if ($comment !== '') {
                $line .= ' | '.$comment;
            }

            return $line;
        })->implode("\n");

        $input = 'Responses: '.$rows->count()."\nAverage: ".$average."\nNotes:\n".$notes;
        $summary = $this->complete(new AiPrompt(
            AiConstant::PURPOSE_SENTIMENT,
            AiConstant::INSTRUCTION_SENTIMENT,
            $input,
        ));

        return new FeedbackSentiment($summary, $this->tone($average), $rows->count());
    }

    public function answerFaq(Event $event, string $question): string
    {
        $event->loadMissing('category');
        $input = implode("\n", [
            'Title: '.$this->plain($event->title, AiConstant::PROMPT_TITLE_LIMIT),
            'Category: '.$this->plain((string) $event->category?->name, AiConstant::PROMPT_CATEGORY_LIMIT),
            'When: '.DisplayTime::format($event->start_at, 'M j, Y g:i A').' – '.DisplayTime::format($event->end_at, 'g:i A'),
            'Venue: '.$this->plain((string) $event->venue, 120),
            'Location: '.$this->plain((string) $event->location, 160),
            'Capacity: '.(int) $event->capacity,
            'About: '.$this->plain((string) $event->description, AiConstant::PROMPT_DESCRIPTION_LIMIT),
            'Question: '.$this->plain($question, AiConstant::PROMPT_QUESTION_LIMIT),
        ]);

        return $this->complete(new AiPrompt(
            AiConstant::PURPOSE_FAQ,
            AiConstant::INSTRUCTION_FAQ,
            $input,
        ));
    }

    /**
     * Parse a natural-language event search into whitelisted filter values.
     * Returns null when the provider output cannot be trusted; callers should
     * fall back to the plain keyword search. AiRateLimitedException propagates.
     *
     * @return array{keyword?: string, category?: int, date_from?: string, date_to?: string, free?: bool}|null
     */
    public function parseSearch(string $query): ?array
    {
        $clean = $this->plain($query, AiConstant::PROMPT_SEARCH_LIMIT);

        if ($clean === '') {
            return null;
        }

        $categories = EventCategory::query()->orderBy('name')->pluck('name')->implode('|');

        $raw = $this->complete(new AiPrompt(
            AiConstant::PURPOSE_SEARCH,
            AiConstant::INSTRUCTION_SEARCH,
            'Query: '.$clean."\nCategories: ".$categories,
        ));

        return $this->decodeSearch($raw);
    }

    /**
     * @return array{keyword?: string, category?: int, date_from?: string, date_to?: string, free?: bool}|null
     */
    private function decodeSearch(string $raw): ?array
    {
        if ($raw === AiConstant::MESSAGE_UNAVAILABLE) {
            return null;
        }

        $raw = trim($raw);

        if (preg_match('/```(?:json)?\s*(.*?)```/s', $raw, $matches) === 1) {
            $raw = trim($matches[1]);
        }

        $data = json_decode($raw, true);

        if (! is_array($data)) {
            return null;
        }

        $out = [];

        if (array_key_exists('keyword', $data)) {
            $out['keyword'] = is_string($data['keyword'])
                ? $this->plain($data['keyword'], AiConstant::SEARCH_CATEGORY_LIMIT)
                : '';
        }

        if (isset($data['category']) && is_string($data['category']) && trim($data['category']) !== '') {
            $category = EventCategory::query()
                ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['category']))])
                ->first();

            if ($category !== null) {
                $out['category'] = (int) $category->id;
            }
        }

        foreach (['date_from', 'date_to'] as $key) {
            if (! isset($data[$key]) || ! is_string($data[$key])) {
                continue;
            }

            try {
                $out[$key] = Carbon::parse(trim($data[$key]))->toDateString();
            } catch (Throwable) {
                // Invalid dates are dropped, never applied.
            }
        }

        if (isset($data['free']) && is_bool($data['free'])) {
            $out['free'] = $data['free'];
        }

        return $out;
    }

    /**
     * Draft structured marketing copy for an event. Returns null when the
     * provider output cannot be trusted; AiRateLimitedException propagates.
     */
    public function generateCopilot(
        string $title,
        string $category,
        string $society = '',
        string $when = '',
        string $venue = '',
    ): ?EventCopilot {
        $input = implode("\n", array_filter([
            'Title: '.$this->plain($title, AiConstant::PROMPT_TITLE_LIMIT),
            'Category: '.$this->plain($category, AiConstant::PROMPT_CATEGORY_LIMIT),
            'Society: '.$this->plain($society, AiConstant::PROMPT_CATEGORY_LIMIT),
            'When: '.$this->plain($when, 80),
            'Venue: '.$this->plain($venue, 120),
        ], fn (string $line): bool => ! str_ends_with($line, ': ')));

        $raw = $this->complete(new AiPrompt(
            AiConstant::PURPOSE_COPILOT,
            AiConstant::INSTRUCTION_COPILOT,
            $input,
        ));

        return $this->decodeCopilot($raw);
    }

    private function decodeCopilot(string $raw): ?EventCopilot
    {
        if ($raw === AiConstant::MESSAGE_UNAVAILABLE) {
            return null;
        }

        $raw = trim($raw);

        if (preg_match('/```(?:json)?\s*(.*?)```/s', $raw, $matches) === 1) {
            $raw = trim($matches[1]);
        }

        $data = json_decode($raw, true);

        if (! is_array($data)) {
            return null;
        }

        $string = function (string $key, int $limit) use ($data): string {
            return isset($data[$key]) && is_string($data[$key])
                ? $this->plain($data[$key], $limit)
                : '';
        };

        $tagline = $string('tagline', AiConstant::COPILOT_TAGLINE_LIMIT);
        $description = $string('description', AiConstant::COPILOT_FIELD_LIMIT);
        $whatsapp = $string('whatsapp_caption', AiConstant::COPILOT_FIELD_LIMIT);
        $urdu = $string('description_urdu', AiConstant::COPILOT_FIELD_LIMIT);

        $hashtags = [];

        if (isset($data['hashtags']) && is_array($data['hashtags'])) {
            foreach ($data['hashtags'] as $tag) {
                if (! is_string($tag)) {
                    continue;
                }

                $clean = $this->plain($tag, AiConstant::COPILOT_HASHTAG_LIMIT);
                $clean = ltrim($clean, '#');

                if ($clean !== '') {
                    $hashtags[] = $clean;
                }

                if (count($hashtags) >= AiConstant::COPILOT_HASHTAGS_MAX) {
                    break;
                }
            }
        }

        if ($tagline === '' && $description === '' && $whatsapp === '' && $urdu === '' && $hashtags === []) {
            return null;
        }

        return new EventCopilot(
            tagline: $tagline,
            description: $description,
            whatsappCaption: $whatsapp,
            hashtags: $hashtags,
            descriptionUrdu: $urdu,
        );
    }

    private function complete(AiPrompt $prompt): string
    {
        $cacheKey = 'ai:'.$prompt->purpose.':'.hash('sha256', $prompt->input);
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $this->ensureWithinRateLimit();

        try {
            $text = trim($this->provider->complete($prompt));
        } catch (Throwable) {
            $text = '';
        }

        if ($text === '') {
            $text = trim($this->local->complete($prompt));
        }

        if ($text === '') {
            $text = AiConstant::MESSAGE_UNAVAILABLE;
        }

        Cache::put($cacheKey, $text, AiConstant::CACHE_SECONDS);

        return $text;
    }

    private function ensureWithinRateLimit(): void
    {
        $actor = auth()->id();
        $key = 'ai-assistant:'.(is_int($actor) ? 'user:'.$actor : 'ip:'.(request()->ip() ?? 'local'));

        if (RateLimiter::tooManyAttempts($key, AiConstant::RATE_MAX)) {
            throw new AiRateLimitedException(AiConstant::MESSAGE_RATE_LIMIT);
        }

        RateLimiter::hit($key, AiConstant::RATE_DECAY_SECONDS);
    }

    private function plain(string $value, int $limit): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', strip_tags($value)));

        return mb_substr($clean, 0, $limit);
    }

    private function tone(float $average): string
    {
        if ($average >= 4) {
            return AiConstant::TONE_POSITIVE;
        }

        if ($average >= 2.5) {
            return AiConstant::TONE_MIXED;
        }

        return AiConstant::TONE_NEGATIVE;
    }
}
