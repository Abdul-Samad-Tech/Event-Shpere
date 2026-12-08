<?php

namespace App\Services\Ai;

use App\Constants\AiConstant;
use App\Contracts\AiProvider;
use App\Types\AiPrompt;
use Carbon\Carbon;

class LocalAiProvider implements AiProvider
{
    public function complete(AiPrompt $prompt): string
    {
        return match ($prompt->purpose) {
            AiConstant::PURPOSE_DESCRIPTION => $this->description($prompt->input),
            AiConstant::PURPOSE_SENTIMENT => $this->sentiment($prompt->input),
            AiConstant::PURPOSE_FAQ => $this->faq($prompt->input),
            AiConstant::PURPOSE_SEARCH => $this->searchParse($prompt->input),
            AiConstant::PURPOSE_COPILOT => $this->copilot($prompt->input),
            default => AiConstant::MESSAGE_UNAVAILABLE,
        };
    }

    private function description(string $input): string
    {
        $title = $this->value($input, 'Title');
        $category = $this->value($input, 'Category');

        if ($title === '') {
            return AiConstant::MESSAGE_UNAVAILABLE;
        }

        $kind = $category !== '' ? $category : 'campus';

        return $title.' is a '.$kind.' event for the campus community. Join classmates for a focused session built around '.$title.'.';
    }

    private function sentiment(string $input): string
    {
        $responses = (int) $this->value($input, 'Responses');
        $average = $this->value($input, 'Average');

        if ($responses < 1) {
            return AiConstant::MESSAGE_NO_FEEDBACK;
        }

        $tone = $this->tone((float) $average);

        return $responses.' anonymous responses average '.$average.' of 5. The overall tone is '.$tone.'.';
    }

    private function faq(string $input): string
    {
        $question = mb_strtolower($this->value($input, 'Question'));

        if (str_contains($question, 'when') || str_contains($question, 'time') || str_contains($question, 'date')) {
            return $this->value($input, 'When');
        }

        if (str_contains($question, 'where') || str_contains($question, 'venue') || str_contains($question, 'location')) {
            return trim($this->value($input, 'Venue').' '.$this->value($input, 'Location'));
        }

        if (str_contains($question, 'seat') || str_contains($question, 'capacity') || str_contains($question, 'how many')) {
            return $this->value($input, 'Capacity').' seats';
        }

        if (str_contains($question, 'what') || str_contains($question, 'about')) {
            $about = $this->value($input, 'About');

            return $about !== '' ? $about : $this->value($input, 'Title');
        }

        return 'I can answer from the public event details: time, place, capacity, and description.';
    }

    private function searchParse(string $input): string
    {
        $query = mb_strtolower($this->value($input, 'Query'));
        $categories = array_values(array_filter(array_map(
            'trim',
            explode('|', $this->value($input, 'Categories')),
        )));

        $result = [
            'keyword' => '',
            'category' => null,
            'date_from' => null,
            'date_to' => null,
            'free' => false,
        ];

        $rest = ' '.$query.' ';

        if (preg_match('/\bfree\b/', $rest) === 1) {
            $result['free'] = true;
            $rest = (string) preg_replace('/\bfree\b/', ' ', $rest);
        }

        $today = Carbon::today('UTC');
        $saturday = $today->dayOfWeek === Carbon::SATURDAY
            ? $today->copy()
            : $today->copy()->next(Carbon::SATURDAY);
        $sunday = $saturday->copy()->addDay();
        $monday = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $today->copy()->endOfWeek(Carbon::SUNDAY);
        $nextMonday = $today->copy()->next(Carbon::MONDAY);

        $phrases = [
            'tomorrow' => [$today->copy()->addDay(), $today->copy()->addDay()],
            'today' => [$today->copy(), $today->copy()],
            'this weekend' => [$saturday, $sunday],
            'weekend' => [$saturday, $sunday],
            'next week' => [$nextMonday, $nextMonday->copy()->addDays(6)],
            'this week' => [$monday, $weekEnd],
        ];

        foreach ($phrases as $phrase => [$from, $to]) {
            if (str_contains($rest, ' '.$phrase.' ')) {
                $result['date_from'] = $from->toDateString();
                $result['date_to'] = $to->toDateString();
                $rest = (string) preg_replace('/\b'.preg_quote($phrase, '/').'\b/', ' ', $rest);
                break;
            }
        }

        if (preg_match_all('/\b\d{4}-\d{2}-\d{2}\b/', $rest, $matches) > 0) {
            $dates = array_values(array_unique($matches[0]));
            $result['date_from'] = $dates[0];
            $result['date_to'] = $dates[1] ?? $dates[0];
            $rest = (string) preg_replace('/\b\d{4}-\d{2}-\d{2}\b/', ' ', $rest);
        }

        usort($categories, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($categories as $name) {
            $needle = preg_quote(mb_strtolower($name), '/');

            if (preg_match('/\b'.$needle.'\b/u', $rest) === 1) {
                $result['category'] = $name;
                $rest = (string) preg_replace('/\b'.$needle.'\b/u', ' ', $rest);
                break;
            }
        }

        $stopwords = [
            'the', 'a', 'an', 'and', 'or', 'for', 'to', 'of', 'in', 'on', 'at', 'with',
            'me', 'i', 'my', 'we', 'our', 'you', 'your', 'any', 'some', 'event', 'events',
            'show', 'find', 'looking', 'want', 'near', 'that', 'is', 'are', 'please',
            'there', 'have', 'has', 'do', 'does', 'can', 'could', 'would', 'should',
            'what', 'which', 'who', 'whom', 'whose', 'when', 'where', 'why', 'how',
            'all', 'both', 'each', 'more', 'most', 'other', 'such', 'no', 'nor', 'not',
            'only', 'own', 'same', 'so', 'than', 'too', 'very', 'just', 'about',
            'into', 'over', 'after', 'before', 'between', 'through', 'during', 'out',
            'off', 'again', 'then', 'once', 'here', 'up', 'down', 'from', 'by', 'as',
        ];

        $words = preg_split('/[^\p{L}\p{N}]+/u', $rest) ?: [];
        $words = array_values(array_filter(
            $words,
            fn (string $word): bool => $word !== '' && ! in_array($word, $stopwords, true),
        ));

        $result['keyword'] = implode(' ', $words);

        return (string) json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    private function copilot(string $input): string
    {
        $title = $this->value($input, 'Title');
        $category = $this->value($input, 'Category');
        $society = $this->value($input, 'Society');
        $when = $this->value($input, 'When');
        $venue = $this->value($input, 'Venue');

        if ($title === '') {
            return AiConstant::MESSAGE_UNAVAILABLE;
        }

        $kind = $category !== '' ? $category : 'campus';
        $host = $society !== '' ? $society : 'the campus community';

        $description = $title.' is a '.$kind.' event hosted by '.$host.'. '
            .'Join fellow students for a focused session built around '.$title.'.'
            .($when !== '' ? ' It runs '.$when.'.' : '')
            .($venue !== '' ? ' Meet at '.$venue.'.' : '');

        $words = preg_split('/\s+/', mb_strtolower($title)) ?: [];
        $stopwords = ['a', 'an', 'the', 'and', 'of', 'for', 'on', 'in', 'at', 'to', 'with'];
        $slugWords = array_values(array_filter(
            $words,
            fn (string $word): bool => $word !== '' && ! in_array($word, $stopwords, true),
        ));
        $slug = implode('', array_map(
            fn (string $word): string => mb_substr($word, 0, 1),
            array_slice($slugWords, 0, 2),
        ));
        $slug = $slug !== '' ? $slug : 'event';
        $categoryTag = $category !== '' ? mb_strtolower(str_replace(' ', '', $category)) : 'campus';

        $result = [
            'tagline' => mb_substr($title.' — a '.$kind.' event you will not want to miss', 0, AiConstant::COPILOT_TAGLINE_LIMIT),
            'description' => $description,
            'whatsapp_caption' => 'Join me at '.$title.'. '.$when.' '.$venue.'. Details: '.$host.'.',
            'hashtags' => [$categoryTag, 'campusevents', 'students', $slug, 'eventsphere'],
            'description_urdu' => $title.' ایک کیمپس '.$kind.' ایونٹ ہے جو '.$host.' کی میزبانی میں منعقد ہو رہا ہے۔ '.$when.' '.($venue !== '' ? $venue.' میں۔' : ''),
        ];

        return (string) json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    private function value(string $input, string $label): string
    {
        foreach (preg_split("/\r\n|\n|\r/", $input) ?: [] as $line) {
            $prefix = $label.': ';

            if (str_starts_with($line, $prefix)) {
                return trim(substr($line, strlen($prefix)));
            }
        }

        return '';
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
