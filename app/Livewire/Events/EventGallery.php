<?php

namespace App\Livewire\Events;

use App\Constants\GalleryConstant;
use App\Models\Event;
use App\Services\EventScheduleService;
use App\Services\GalleryModerationService;
use App\Constants\PulseConstant;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Lazy;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Lazy(isolate: false)]
class EventGallery extends Component
{
    use WithFileUploads;

    public Event $event;

    public $photo = null;

    public string $flashMessage = '';

    public string $flashType = '';

    public function mount(Event $event): void
    {
        $this->event = $event;
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.event-gallery', $params);
    }

    public function updatedPhoto(GalleryModerationService $gallery): void
    {
        $user = auth()->user();

        if ($user === null || ! $this->photo instanceof TemporaryUploadedFile) {
            return;
        }

        $this->validate([
            'photo' => ['required', 'image', 'max:'.GalleryConstant::MAX_KILOBYTES],
        ]);

        try {
            $gallery->upload($user, $this->event, $this->photo);
            $this->flashMessage = GalleryConstant::FLASH_UPLOADED;
            $this->flashType = 'success';
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
        }

        $this->photo = null;
        $this->event->refresh();
    }

    public function approve(int $mediaId, GalleryModerationService $gallery): void
    {
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        try {
            $gallery->approve($user, $this->event, $mediaId);
            $this->flashMessage = GalleryConstant::FLASH_APPROVED;
            $this->flashType = 'success';
            $this->event->refresh();
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
        }
    }

    public function reject(int $mediaId, GalleryModerationService $gallery): void
    {
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        try {
            $gallery->reject($user, $this->event, $mediaId);
            $this->flashMessage = GalleryConstant::FLASH_REJECTED;
            $this->flashType = 'success';
            $this->event->refresh();
        } catch (InvalidArgumentException $exception) {
            $this->flashMessage = $exception->getMessage();
            $this->flashType = 'error';
        }
    }

    public function render(GalleryModerationService $gallery, EventScheduleService $schedule): View
    {
        $user = auth()->user();
        $ended = $schedule->status($this->event) === PulseConstant::STATUS_ENDED;

        return view('livewire.events.event-gallery', [
            'mediaItems' => $gallery->publicMedia($this->event),
            'pendingItems' => $user !== null && $gallery->canModerate($user, $this->event)
                ? $gallery->pendingMedia($this->event)
                : collect(),
            'canUpload' => $user !== null && $gallery->canUpload($user, $this->event),
            'canModerate' => $user !== null && $gallery->canModerate($user, $this->event),
            'eventEnded' => $ended,
        ]);
    }
}
