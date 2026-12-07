<?php

namespace App\Services\Ai;

use App\Constants\AiConstant;
use App\Contracts\AiProvider;
use App\Types\AiPrompt;

class LocalAiProvider implements AiProvider
{
    public function complete(AiPrompt $prompt): string
    {
        return match ($prompt->purpose) {
            AiConstant::PURPOSE_DESCRIPTION => $this->description($prompt->input),
            AiConstant::PURPOSE_SENTIMENT => $this->sentiment($prompt->input),
            AiConstant::PURPOSE_FAQ => $this->faq($prompt->input),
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
