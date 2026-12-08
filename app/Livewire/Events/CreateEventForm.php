<?php

namespace App\Livewire\Events;

use App\Constants\AiConstant;
use App\Constants\AppConstant;
use App\Constants\EventLocationConstant;
use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Constants\SessionConstant;
use App\Constants\UiConstant;
use App\Enums\EventStatus;
use App\Exceptions\AiRateLimitedException;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Society;
use App\Services\AiAssistantService;
use App\Services\CapacityAdvisorService;
use App\Services\EventLocationService;
use App\Services\QuestService;
use App\Services\SessionScheduleService;
use App\Services\TeamService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.eventsphere')]
class CreateEventForm extends Component
{
    use WithFileUploads;

    public int $step = UiConstant::WIZARD_STEP_BASICS;

    public string $title = '';

    public string $description = '';

    public string $event_category_id = '';

    public string $society_id = '';

    public string $venue = '';

    public string $location = '';

    public string $start_at = '';

    public string $end_at = '';

    public int $capacity = AppConstant::DEFAULT_EVENT_CAPACITY;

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

    public function mount(): void
    {
        $user = auth()->user();

        if ($user === null
            || (! $user->hasRole(RoleConstant::ROLE_ORGANIZER) && ! $user->hasRole(RoleConstant::ROLE_ADMIN))) {
            abort(403);
        }
    }

    public function nextStep(): void
    {
        if ($this->step === UiConstant::WIZARD_STEP_BASICS) {
            $this->validateBasics();
            $this->step = UiConstant::WIZARD_STEP_SCHEDULE;

            return;
        }

        if ($this->step === UiConstant::WIZARD_STEP_SCHEDULE) {
            $this->validateSchedule();
            $this->sessions = app(SessionScheduleService::class)->normalize($this->sessions);
            $this->step = UiConstant::WIZARD_STEP_MEDIA;

            return;
        }

        if ($this->step === UiConstant::WIZARD_STEP_MEDIA) {
            $this->validateMedia();
            $this->step = UiConstant::WIZARD_STEP_REVIEW;
        }
    }

    public function previousStep(): void
    {
        if ($this->step > UiConstant::WIZARD_STEP_BASICS) {
            $this->step--;
        }
    }

    public function addSession(): void
    {
        $this->sessions[] = $this->blankSession();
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

    public function submit(QuestService $questService, SessionScheduleService $sessions): void
    {
        $this->validateBasics();
        $this->validateSchedule();
        $this->validate($this->sessionRules());
        $this->sessions = $sessions->normalize($this->sessions);
        $this->validateMedia();

        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $slug = $this->uniqueSlug($this->title);
        $team = app(TeamService::class)->settingsFromInput([
            'team_size_min' => $this->team_size_min,
            'team_size_max' => $this->team_size_max,
            'team_deadline_at' => $this->team_deadline_at,
        ], $this->capacity);

        $event = Event::query()->create([
            'title' => $this->title,
            'slug' => $slug,
            'description' => $this->description,
            'event_category_id' => (int) $this->event_category_id,
            'society_id' => $this->society_id === '' ? null : (int) $this->society_id,
            'venue' => $this->venue,
            'location' => $this->location,
            'start_at' => Carbon::parse($this->start_at, 'UTC'),
            'end_at' => Carbon::parse($this->end_at, 'UTC'),
            'capacity' => $this->capacity,
            'team_size_min' => $team['team_size_min'],
            'team_size_max' => $team['team_size_max'],
            'team_deadline_at' => $team['team_deadline_at'],
            'status' => EventStatus::Pending,
            'organizer_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $this->persistMedia($event);
        $sessions->sync($event, $this->sessions);
        $questService->seedForEvent($event);

        $this->redirectRoute(RouteConstant::EVENTS_SHOW, $event, navigate: true);
    }

    public function draftDescription(AiAssistantService $assistant): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'event_category_id' => ['required', Rule::exists('event_categories', 'id')],
        ]);

        $category = EventCategory::query()->find((int) $this->event_category_id);

        if ($category === null) {
            return;
        }

        $this->assistantError = '';
        $this->assistantNotice = '';

        try {
            $this->description = $assistant->generateDescription($this->title, $category->name);
            $this->assistantNotice = AiConstant::LABEL_DRAFT_READY;
        } catch (AiRateLimitedException $exception) {
            $this->assistantError = $exception->getMessage();
        }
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

        $this->assistantError = '';
        $this->assistantNotice = '';

        $when = '';

        if ($this->start_at !== '') {
            try {
                $when = Carbon::parse($this->start_at)->format('M j, Y g:i A');
            } catch (\Throwable) {
                $when = '';
            }
        }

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

    public function applySuggestedCapacity(int $value): void
    {
        if ($value >= AppConstant::CAPACITY_MIN) {
            $this->capacity = min(AppConstant::CAPACITY_MAX, $value);
            $this->dispatch('capacity-synced');
        }
    }

    public function render(CapacityAdvisorService $advisor, EventLocationService $eventLocationService): View
    {
        /** @var Collection<int, EventCategory> $categories */
        $categories = EventCategory::query()->orderBy('name')->get();
        /** @var Collection<int, Society> $societies */
        $societies = Society::query()->orderBy('name')->get();

        $selectedCategory = null;
        $advice = null;

        if ($this->event_category_id !== '') {
            $selectedCategory = $categories->firstWhere('id', (int) $this->event_category_id);
            $advice = $advisor->advise((int) $this->event_category_id, $this->capacity);
        }

        return view('livewire.events.create-event-form', [
            'categories' => $categories,
            'societies' => $societies,
            'selectedCategory' => $selectedCategory,
            'selectedSociety' => $societies->firstWhere('id', (int) $this->society_id),
            'advice' => $advice,
            'locationLinks' => $eventLocationService->linksFor($this->venue, $this->location),
        ]);
    }

    private function validateBasics(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20'],
            'event_category_id' => ['required', Rule::exists('event_categories', 'id')],
            'society_id' => ['nullable', Rule::exists('societies', 'id')],
        ]);
    }

    private function validateSchedule(): void
    {
        $teams = app(TeamService::class);

        $this->validate([
            'venue' => ['required', 'string', 'max:'.EventLocationConstant::MAX_LENGTH],
            'location' => ['required', 'string', 'max:'.EventLocationConstant::MAX_LENGTH],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'capacity' => ['required', 'integer', 'min:'.AppConstant::CAPACITY_MIN, 'max:'.AppConstant::CAPACITY_MAX],
            ...$teams->fieldRules(),
            ...$this->sessionRules(),
        ]);

        $teams->settingsFromInput([
            'team_size_min' => $this->team_size_min,
            'team_size_max' => $this->team_size_max,
            'team_deadline_at' => $this->team_deadline_at,
        ], $this->capacity);
    }

    /**
     * @return array<string, list<string>>
     */
    private function sessionRules(): array
    {
        return [
            'sessions' => ['array'],
            'sessions.*.title' => ['nullable', 'string', 'max:'.SessionConstant::TITLE_MAX],
            'sessions.*.speaker_name' => ['nullable', 'string', 'max:'.SessionConstant::SPEAKER_MAX],
            'sessions.*.speaker_bio' => ['nullable', 'string', 'max:'.SessionConstant::BIO_MAX],
            'sessions.*.track' => ['nullable', 'string', 'max:'.SessionConstant::TRACK_MAX],
            'sessions.*.room' => ['nullable', 'string', 'max:'.SessionConstant::ROOM_MAX],
            'sessions.*.starts_at' => ['nullable', 'date'],
            'sessions.*.ends_at' => ['nullable', 'date'],
            'sessions.*.capacity' => ['nullable', 'integer', 'min:1', 'max:'.AppConstant::CAPACITY_MAX],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function blankSession(): array
    {
        return [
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

    private function validateMedia(): void
    {
        $this->validate([
            'coverImage' => ['nullable', 'image', 'max:5120'],
            'galleryImages' => ['nullable', 'array', 'max:12'],
            'galleryImages.*' => ['image', 'max:5120'],
        ]);
    }

    private function persistMedia(Event $event): void
    {
        if ($this->coverImage instanceof TemporaryUploadedFile) {
            $path = $this->coverImage->store('covers', 'public');
            $event->update(['cover_image' => $path]);
            $event->addMediaFromDisk($path, 'public')
                ->preservingOriginal()
                ->toMediaCollection('cover');
        }

        foreach ($this->galleryImages as $galleryImage) {
            if (! $galleryImage instanceof TemporaryUploadedFile) {
                continue;
            }

            $path = $galleryImage->store('gallery', 'public');
            $event->addMediaFromDisk($path, 'public')
                ->usingFileName($galleryImage->getClientOriginalName())
                ->toMediaCollection('gallery');
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (Event::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
