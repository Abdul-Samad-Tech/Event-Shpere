<?php

namespace App\Livewire\Events;

use App\Constants\AiConstant;
use App\Exceptions\AiRateLimitedException;
use App\Models\Event;
use App\Services\AiAssistantService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class EventFaqAssistant extends Component
{
    public Event $event;

    public string $question = '';

    public string $answer = '';

    public string $error = '';

    public function ask(AiAssistantService $assistant): void
    {
        $this->validate([
            'question' => ['required', 'string', 'max:'.AiConstant::PROMPT_QUESTION_LIMIT],
        ]);

        $this->error = '';

        try {
            $this->answer = $assistant->answerFaq($this->event, $this->question);
        } catch (AiRateLimitedException $exception) {
            $this->answer = '';
            $this->error = $exception->getMessage();
        }
    }

    public function render(): View
    {
        return view('livewire.events.event-faq-assistant');
    }
}
