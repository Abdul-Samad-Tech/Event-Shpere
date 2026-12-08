<?php

namespace App\Livewire\Events;

use App\Constants\AiConstant;
use App\Constants\AppConstant;
use App\Constants\EventLocationConstant;
use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Constants\SessionConstant;
use App\Exceptions\AiRateLimitedException;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Society;
use App\Services\AiAssistantService;
use App\Services\EventLocationService;
use App\Services\SessionScheduleService;
use App\Services\TeamService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Layout('layouts.eventsphere')]
class EditEventForm extends Component
{
    use WithFileUploads;

    public Event $event;

    public string $title = '';

    public string $description = '';

    public string $event_category_id = '';

    public string $society_id = '';

    public string $venue = '';

    public string $location = '';

    public string $start_at = '';

    public string $end_at = '';

    public int $capacity = 100;

    public string $team_size_min = '';

    public string $team_size_max = '';

    public string $team_deadline_at = '';

    public mixed $coverImage = null;

    public string $assistantNotice = '';

    public string $assistantError = '';

    public string $copilotTagline = '';

    public string $copilotWhatsapp = '';

    public string $copilotHashtags = '';

    public string $copilotDescriptionUrdu = '';

    public bool $copilotGenerated = false;

    /**
     * @var list<array<string, mixed>>
     */
    public array $sessions = [];

    /**
     * @var array<int, TemporaryUploadedFile|string>
     */
    public array $galleryImages = [];

    public function mount(Event $event): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $isOwner = (int) $event->organizer_id === (int) $user->id;
        $isAdmin = $user->hasRole(RoleConstant::ROLE_ADMIN);

        if (! $isOwner && ! $isAdmin) {
            abort(403);
        }

        $this->event = $event;
        $this->title = $event->title;
        $this->description = $event->description;
        $this->event_category_id = (string) $event->event_category_id;
        $this->society_id = $event->society_id === null ? '' : (string) $event->society_id;
        $this->venue = $event->venue;
        $this->location = (string) ($event->location ?? '');
        $this->start_at = $event->start_at->utc()->format('Y-m-d\TH:i');
        $this->end_at = $event->end_at->utc()->format('Y-m-d\TH:i');
        $this->capacity = (int) $event->capacity;
        $this->team_size_min = $event->team_size_min === null ? '' : (string) $event->team_size_min;
        $this->team_size_max = $event->team_size_max === null ? '' : (string) $event->team_size_max;
        $this->team_deadline_at = $event->team_deadline_at?->utc()->format('Y-m-d\TH:i') ?? '';
        $this->sessions = $event->sessions->map(fn ($session): array => [
            'id' => $session->id,
            'title' => $session->title,
            'speaker_name' => (string) $session->speaker_name,
            'speaker_bio' => (string) $session->speaker_bio,
            'track' => (string) $session->track,
            'room' => (string) $session->room,
            'starts_at' => $session->starts_at->utc()->format('Y-m-d\TH:i'),
            'ends_at' => $session->ends_at->utc()->format('Y-m-d\TH:i'),
            'capacity' => $session->capacity === null ? '' : (string) $session->capacity,
        ])->all();
    }

    public function addSession(): void
    {
        $this->sessions[] = [
            'id' => null,
            'title' => '',
            'speaker_name' => '',
            'speaker_bio' => '',
            'track' => '',
            'room' => '',
            'starts_at' => '',
            'ends_at' => '',
            'capacity' => '',
        ];
    }

    public function removeSession(int $index): void
    {
        unset($this->sessions[$index]);
        $this->sessions = array_values($this->sessions);
    }

    public function removeGalleryImage(int $index): void
    {
        if (! array_key_exists($index, $this->galleryImages)) {
            return;
        }

        unset($this->galleryImages[$index]);
        $this->galleryImages = array_values($this->galleryImages);
    }

    public function deleteExistingGalleryMedia(int $mediaId): void
    {
        $media = $this->event->getMedia('gallery')->firstWhere('id', $mediaId);

        if ($media instanceof Media) {
            $media->delete();
        }

        $this->event->refresh();
    }

    public function save(SessionScheduleService $sessions): void
    {
        $teams = app(TeamService::class);
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20'],
            'event_category_id' => ['required', Rule::exists('event_categories', 'id')],
            'society_id' => ['nullable', Rule::exists('societies', 'id')],
            'venue' => ['required', 'string', 'max:'.EventLocationConstant::MAX_LENGTH],
            'location' => ['required', 'string', 'max:'.EventLocationConstant::MAX_LENGTH],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            ...$teams->fieldRules(),
            'coverImage' => ['nullable', 'image', 'max:5120'],
            'galleryImages' => ['nullable', 'array', 'max:12'],
            'galleryImages.*' => ['image', 'max:5120'],
            'sessions' => ['array'],
            'sessions.*.title' => ['nullable', 'string', 'max:'.SessionConstant::TITLE_MAX],
            'sessions.*.speaker_name' => ['nullable', 'string', 'max:'.SessionConstant::SPEAKER_MAX],
            'sessions.*.speaker_bio' => ['nullable', 'string', 'max:'.SessionConstant::BIO_MAX],
            'sessions.*.track' => ['nullable', 'string', 'max:'.SessionConstant::TRACK_MAX],
            'sessions.*.room' => ['nullable', 'string', 'max:'.SessionConstant::ROOM_MAX],
            'sessions.*.starts_at' => ['nullable', 'date'],
            'sessions.*.ends_at' => ['nullable', 'date'],
            'sessions.*.capacity' => ['nullable', 'integer', 'min:1', 'max:'.AppConstant::CAPACITY_MAX],
        ]);

        $team = $teams->settingsFromInput($validated, (int) $validated['capacity']);

        $slug = $this->event->title !== $validated['title']
            ? $this->uniqueSlug($validated['title'], $this->event->id)
            : $this->event->slug;

        $this->event->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'],
            'event_category_id' => (int) $validated['event_category_id'],
            'society_id' => ($validated['society_id'] ?? '') === '' ? null : (int) $validated['society_id'],
            'venue' => $validated['venue'],
            'location' => $validated['location'],
            'start_at' => Carbon::parse($validated['start_at'], 'UTC'),
            'end_at' => Carbon::parse($validated['end_at'], 'UTC'),
            'capacity' => (int) $validated['capacity'],
            'team_size_min' => $team['team_size_min'],
            'team_size_max' => $team['team_size_max'],
            'team_deadline_at' => $team['team_deadline_at'],
        ]);

        $sessions->sync($this->event, $this->sessions);
        $this->persistMedia();

        $this->redirectRoute(RouteConstant::EVENTS_SHOW, $this->event, navigate: true);
    }

    public function assistCopilot(AiAssistantService $assistant): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'event_category_id' => ['required', Rule::exists('event_categories', 'id')],
        ]);

        $category = EventCategory::query()->find((int) $this->event_category_id);

        if ($category === null) {
            return;
        }

        $society = $this->society_id === ''
            ? ''
            : (string) (Society::query()->find((int) $this->society_id)?->name ?? '');

        $when = '';

        if ($this->start_at !== '') {
            try {
                $when = Carbon::parse($this->start_at)->format('M j, Y g:i A');
            } catch (\Throwable) {
                $when = '';
            }
        }

        $this->assistantError = '';
        $this->assistantNotice = '';

        try {
            $copilot = $assistant->generateCopilot(
                $this->title,
                $category->name,
                $society,
                $when,
                $this->venue,
            );
        } catch (AiRateLimitedException $exception) {
            $this->assistantError = $exception->getMessage();

            return;
        }

        if ($copilot === null) {
            $this->assistantError = AiConstant::MESSAGE_COPILOT_EMPTY;

            return;
        }

        if ($copilot->description !== '') {
            $this->description = $copilot->description;
        }

        $this->copilotTagline = $copilot->tagline;
        $this->copilotWhatsapp = $copilot->whatsappCaption;
        $this->copilotHashtags = implode(' ', array_map(
            fn (string $tag): string => '#'.$tag,
            $copilot->hashtags,
        ));
        $this->copilotDescriptionUrdu = $copilot->descriptionUrdu;
        $this->copilotGenerated = true;
        $this->assistantNotice = AiConstant::LABEL_COPILOT_READY;
    }

    public function render(EventLocationService $eventLocationService): View
    {
        /** @var Collection<int, EventCategory> $categories */
        $categories = EventCategory::query()->orderBy('name')->get();

        return view('livewire.events.edit-event-form', [
            'categories' => $categories,
            'societies' => Society::query()->orderBy('name')->get(),
            'existingGallery' => $this->event->getMedia('gallery'),
            'locationLinks' => $eventLocationService->linksFor($this->venue, $this->location),
        ]);
    }

    private function persistMedia(): void
    {
        if ($this->coverImage instanceof TemporaryUploadedFile) {
            if (filled($this->event->cover_image) && Storage::disk('public')->exists($this->event->cover_image)) {
                Storage::disk('public')->delete($this->event->cover_image);
            }

            $this->event->clearMediaCollection('cover');

            $path = $this->coverImage->store('covers', 'public');
            $this->event->update(['cover_image' => $path]);
            $this->event->addMediaFromDisk($path, 'public')
                ->preservingOriginal()
                ->toMediaCollection('cover');
        }

        foreach ($this->galleryImages as $galleryImage) {
            if (! $galleryImage instanceof TemporaryUploadedFile) {
                continue;
            }

            $path = $galleryImage->store('gallery', 'public');
            $this->event->addMediaFromDisk($path, 'public')
                ->usingFileName($galleryImage->getClientOriginalName())
                ->toMediaCollection('gallery');
        }
    }

    private function uniqueSlug(string $title, int $ignoreId): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (Event::query()->where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
