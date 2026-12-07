<?php

namespace App\Livewire\Events;

use App\Constants\AnnouncementConstant;
use App\Models\Event;
use App\Services\EventAnnouncementService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class EventAnnouncementForm extends Component
{
    public Event $event;

    public string $body = '';

    public string $flashMessage = '';

    public function mount(Event $event): void
    {
        $this->event = $event;
    }

    public function post(EventAnnouncementService $announcements): void
    {
        $user = auth()->user();

        if ($user === null || ! $announcements->canPost($user, $this->event)) {
            abort(403);
        }

        $validated = $this->validate([
            'body' => ['required', 'string', 'max:'.AnnouncementConstant::MAX_BODY],
        ]);

        $announcements->post($this->event, $user, $validated['body']);
        $this->reset('body');
        $this->flashMessage = AnnouncementConstant::LABEL_SENT;
    }

    public function render(EventAnnouncementService $announcements): View
    {
        $user = auth()->user();

        return view('livewire.events.event-announcement-form', [
            'announcements' => $announcements->recent($this->event),
            'canPost' => $user !== null && $announcements->canPost($user, $this->event),
            'heading' => AnnouncementConstant::LABEL_HEADING,
            'postLabel' => AnnouncementConstant::LABEL_POST,
            'placeholder' => AnnouncementConstant::LABEL_PLACEHOLDER,
            'emptyLabel' => AnnouncementConstant::LABEL_EMPTY,
            'maxBody' => AnnouncementConstant::MAX_BODY,
        ]);
    }
}
