<?php

namespace App\Livewire\Feedback;

use App\Constants\FeedbackConstant;
use App\Constants\GamificationConstant;
use App\Constants\PulseConstant;
use App\Constants\QuestConstant;
use App\Constants\UiConstant;
use App\Enums\QuestType;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Feedback as FeedbackModel;
use App\Models\User;
use App\Services\EventScheduleService;
use App\Services\GamificationService;
use App\Services\QuestService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

#[Lazy(isolate: false)]
class FeedbackForm extends Component
{
    public Event $event;

    public int $rating = 0;

    public string $comment = '';

    public bool $expanded = false;

    public bool $canSubmit = false;

    public bool $alreadySubmitted = false;

    public bool $isWaitlisted = false;

    public bool $eventEnded = false;

    public string $flashMessage = '';

    public string $flashType = '';

    public function mount(Event $event): void
    {
        $this->event = $event;
        $this->refreshEligibility();
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.feedback-form', $params);
    }

    #[On('registration-updated')]
    public function onRegistrationUpdated(): void
    {
        $this->refreshEligibility();
    }

    public function pickEmoji(int $rating): void
    {
        if (! $this->canSubmit || $rating < UiConstant::MIN_RATING || $rating > UiConstant::MAX_RATING) {
            return;
        }

        $this->rating = $rating;
        $this->expanded = true;
    }

    public function setRating(int $rating): void
    {
        $this->pickEmoji($rating);
    }

    public function submit(GamificationService $gamificationService, QuestService $questService): void
    {
        $user = auth()->user();

        if ($user === null || ! $this->canSubmit || $this->alreadySubmitted) {
            return;
        }

        $this->validate([
            'rating' => ['required', 'integer', 'min:'.UiConstant::MIN_RATING, 'max:'.UiConstant::MAX_RATING],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        FeedbackModel::query()->create([
            'event_id' => $this->event->id,
            'user_id' => $user->id,
            'rating' => $this->rating,
            'comment' => $this->comment !== '' ? $this->comment : null,
        ]);

        $gamificationService->awardPoints(
            $user,
            GamificationConstant::POINTS_FEEDBACK,
            'event_feedback'
        );

        $this->maybeCompleteRapidFeedback($user, $questService);

        $this->alreadySubmitted = true;
        $this->canSubmit = false;
        $this->expanded = false;
        $this->flashMessage = FeedbackConstant::LABEL_THANKS.' +'.GamificationConstant::POINTS_FEEDBACK.' points awarded.';
        $this->flashType = 'success';
    }

    public function render(): View
    {
        return view('livewire.feedback.feedback-form', [
            'emojis' => FeedbackConstant::emojis(),
        ]);
    }

    private function refreshEligibility(): void
    {
        $user = auth()->user();
        $this->isWaitlisted = false;
        $this->eventEnded = app(EventScheduleService::class)->status($this->event) === PulseConstant::STATUS_ENDED;

        if ($user === null) {
            $this->canSubmit = false;
            $this->alreadySubmitted = false;

            return;
        }

        $this->alreadySubmitted = FeedbackModel::query()
            ->where('event_id', $this->event->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($this->alreadySubmitted) {
            $this->canSubmit = false;

            return;
        }

        $registration = EventRegistration::query()
            ->where('event_id', $this->event->id)
            ->where('user_id', $user->id)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->latest('registered_at')
            ->first();

        $this->isWaitlisted = $registration?->status === RegistrationStatus::Waitlisted;
        $this->canSubmit = $this->eventEnded && $registration?->status === RegistrationStatus::Registered;
    }

    private function maybeCompleteRapidFeedback(User $user, QuestService $questService): void
    {
        $registration = EventRegistration::query()
            ->with('attendance')
            ->where('event_id', $this->event->id)
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Registered)
            ->latest('registered_at')
            ->first();

        $checkedInAt = $registration?->attendance?->checked_in_at;

        if ($checkedInAt === null) {
            return;
        }

        $elapsed = (int) $checkedInAt->diffInMinutes(Carbon::now('UTC'));

        if ($elapsed > QuestConstant::RAPID_FEEDBACK_MINUTES) {
            return;
        }

        $questService->complete($user, $this->event, QuestType::RapidFeedback);
    }
}
