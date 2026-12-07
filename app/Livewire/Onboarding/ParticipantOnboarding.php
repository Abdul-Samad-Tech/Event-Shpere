<?php

namespace App\Livewire\Onboarding;

use App\Constants\OnboardingConstant;
use App\Constants\RecommendationConstant;
use App\Constants\RouteConstant;
use App\Services\OnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
class ParticipantOnboarding extends Component
{
    public int $step = OnboardingConstant::STEP_INTERESTS;

    /**
     * @var list<int>
     */
    public array $categoryIds = [];

    public string $bucket = '';

    public function mount(OnboardingService $onboarding): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        if (! $onboarding->needsOnboarding($user)) {
            $this->redirect(route(RouteConstant::DASHBOARD), navigate: true);
        }
    }

    public function next(): void
    {
        $this->validate();

        if ($this->step < OnboardingConstant::STEP_COUNT) {
            $this->step++;
        }
    }

    public function back(): void
    {
        if ($this->step > OnboardingConstant::STEP_INTERESTS) {
            $this->step--;
        }
    }

    public function skip(OnboardingService $onboarding): void
    {
        $this->store($onboarding);
    }

    public function finish(OnboardingService $onboarding): void
    {
        $this->validate();
        $this->store($onboarding);
    }

    public function render(OnboardingService $onboarding): View
    {
        $categories = $onboarding->categories();

        return view('livewire.onboarding.participant-onboarding', [
            'categories' => $categories,
            'picked' => $categories->whereIn('id', array_map('intval', $this->categoryIds))->values(),
            'bucketLabel' => RecommendationConstant::BUCKET_LABELS[$this->bucket] ?? OnboardingConstant::LABEL_ANY_TIME,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'categoryIds' => ['array'],
            'categoryIds.*' => ['integer', 'exists:event_categories,id'],
            'bucket' => ['string', Rule::in(['', ...array_keys(RecommendationConstant::BUCKET_LABELS)])],
        ];
    }

    private function store(OnboardingService $onboarding): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $onboarding->complete(
            $user,
            $this->categoryIds,
            $this->bucket === '' ? null : $this->bucket,
        );

        $this->redirect(route(RouteConstant::DASHBOARD_PARTICIPANT), navigate: true);
    }
}
