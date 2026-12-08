<?php

namespace App\Services;

use App\Constants\RecommendationConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\DisplayTime;
use App\Types\Recommendation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class RecommendationService
{
    /** @var array<string, mixed>|null */
    private ?array $signals = null;

    private ?int $signalsUserId = null;

    /**
     * @return Collection<int, Recommendation>
     */
    public function recommendFor(User $user, int $limit = RecommendationConstant::LIMIT): Collection
    {
        $history = EventRegistration::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                RegistrationStatus::Registered,
                RegistrationStatus::Waitlisted,
            ])
            ->with('event:id,event_category_id,start_at,title')
            ->get();

        $historyScores = $history
            ->pluck('event.event_category_id')
            ->filter()
            ->countBy();

        $interestIds = collect($user->interest_category_ids ?? [])
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $categoryScores = $historyScores->map(fn (mixed $count): int => (int) $count);

        foreach ($interestIds as $categoryId) {
            $categoryScores[$categoryId] = (int) ($categoryScores[$categoryId] ?? 0) + RecommendationConstant::INTEREST_WEIGHT;
        }

        $historyBucket = $this->preferredBucket($history);
        $preferredBucket = $historyBucket ?? $this->storedBucket($user);
        $followedIds = $user->followedSocieties()
            ->pluck('societies.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
        $now = Carbon::now('UTC');

        $candidates = Event::query()
            ->with(['category', 'media', 'society'])
            ->where('status', EventStatus::Approved)
            ->where('start_at', '>', $now)
            ->whereDoesntHave('registrations', function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->where('status', '!=', RegistrationStatus::Cancelled);
            })
            ->get();

        $recentCounts = $this->recentCounts($candidates->modelKeys(), $now);

        return $candidates
            ->map(function (Event $event) use ($categoryScores, $historyScores, $interestIds, $now, $preferredBucket, $historyBucket, $recentCounts, $followedIds): array {
                $categoryScore = (int) $categoryScores->get($event->event_category_id, 0);
                $historyScore = (int) $historyScores->get($event->event_category_id, 0);
                $fromInterest = in_array((int) $event->event_category_id, $interestIds, true);
                $daysUntilStart = $event->start_at->isFuture()
                    ? (int) $now->diffInDays($event->start_at)
                    : 0;
                $recencyBoost = max(0, 30 - $daysUntilStart);
                $bucket = $this->bucket($event->start_at);
                $timeMatch = $preferredBucket !== null && $bucket === $preferredBucket;
                $recent = (int) ($recentCounts[$event->id] ?? 0);
                $trendBoost = min(20, $recent * 2);
                $fromSociety = $event->society_id !== null && in_array((int) $event->society_id, $followedIds, true);
                $score = ($categoryScore * 10) + $recencyBoost + ($timeMatch ? 15 : 0) + $trendBoost
                    + ($fromSociety ? RecommendationConstant::SOCIETY_WEIGHT : 0);

                return [
                    'recommendation' => new Recommendation(
                        event: $event,
                        reason: $this->reason($event, $historyScore, $fromInterest, $timeMatch, $historyBucket !== null, $bucket, $recent, $fromSociety),
                    ),
                    'score' => $score,
                ];
            })
            ->sortByDesc(static fn (array $row): int => $row['score'])
            ->take($limit)
            ->values()
            ->map(static fn (array $row): Recommendation => $row['recommendation']);
    }

    public function fitReason(?User $user, Event $event): ?string
    {
        if ($user === null) {
            return null;
        }

        $signals = $this->signals($user);
        $historyScore = $this->historyScore($signals, $event);
        $fromInterest = $event->event_category_id !== null
            && in_array((int) $event->event_category_id, $signals['interestIds'], true);
        $bucket = $this->bucket($event->start_at);
        $timeMatch = $signals['preferredBucket'] !== null && $bucket === $signals['preferredBucket'];
        $event->loadMissing(['category', 'society']);
        $fromSociety = $event->society_id !== null
            && in_array((int) $event->society_id, $signals['followedIds'], true);

        if ($historyScore === 0 && ! $fromInterest && ! $timeMatch && ! $fromSociety) {
            return null;
        }

        return $this->reason(
            $event,
            $historyScore,
            $fromInterest,
            $timeMatch,
            $signals['historyBucket'] !== null,
            $bucket,
            0,
            $fromSociety,
        );
    }

    /**
     * Deterministic 0-98 match score for authenticated users, or null when
     * there is no personalization signal for this event.
     */
    public function matchPercent(User $user, Event $event): ?int
    {
        $signals = $this->signals($user);
        $historyScore = $this->historyScore($signals, $event);
        $fromInterest = $event->event_category_id !== null
            && in_array((int) $event->event_category_id, $signals['interestIds'], true);
        $bucket = $this->bucket($event->start_at);
        $timeMatch = $signals['preferredBucket'] !== null && $bucket === $signals['preferredBucket'];
        $fromSociety = $event->society_id !== null
            && in_array((int) $event->society_id, $signals['followedIds'], true);

        if ($historyScore === 0 && ! $fromInterest && ! $timeMatch && ! $fromSociety) {
            return null;
        }

        $percent = 45
            + min(30, $historyScore * 12)
            + ($fromInterest ? 15 : 0)
            + ($timeMatch ? 10 : 0)
            + ($fromSociety ? 10 : 0);

        return min(98, $percent);
    }

    /**
     * Per-request personalization signals shared by fitReason() and
     * matchPercent() so listing N events costs one history query.
     *
     * @return array{history: Collection<int, EventRegistration>, interestIds: list<int>, preferredBucket: ?string, historyBucket: ?string, followedIds: list<int>}
     */
    private function signals(User $user): array
    {
        if ($this->signals !== null && $this->signalsUserId === $user->id) {
            return $this->signals;
        }

        $history = EventRegistration::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                RegistrationStatus::Registered,
                RegistrationStatus::Waitlisted,
            ])
            ->with('event:id,event_category_id,start_at,title')
            ->get();

        $interestIds = collect($user->interest_category_ids ?? [])
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->all();

        $historyBucket = $this->preferredBucket($history);

        $this->signals = [
            'history' => $history,
            'interestIds' => $interestIds,
            'preferredBucket' => $historyBucket ?? $this->storedBucket($user),
            'historyBucket' => $historyBucket,
            'followedIds' => $user->followedSocieties()
                ->pluck('societies.id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all(),
        ];
        $this->signalsUserId = $user->id;

        return $this->signals;
    }

    /**
     * @param  array<string, mixed>  $signals
     */
    private function historyScore(array $signals, Event $event): int
    {
        /** @var Collection<int, EventRegistration> $history */
        $history = $signals['history'];

        return (int) $history
            ->where('event_id', '!=', $event->id)
            ->pluck('event.event_category_id')
            ->filter()
            ->countBy()
            ->get($event->event_category_id, 0);
    }

    public function bucket(?CarbonInterface $start): string
    {
        $local = DisplayTime::convert($start);
        $hour = $local === null ? 12 : (int) $local->format('G');

        if ($hour >= 5 && $hour < 12) {
            return RecommendationConstant::BUCKET_MORNING;
        }

        if ($hour >= 12 && $hour < 17) {
            return RecommendationConstant::BUCKET_AFTERNOON;
        }

        if ($hour >= 17 && $hour < 22) {
            return RecommendationConstant::BUCKET_EVENING;
        }

        return RecommendationConstant::BUCKET_NIGHT;
    }

    /**
     * @param  Collection<int, EventRegistration>  $history
     */
    private function preferredBucket(Collection $history): ?string
    {
        $counts = $history
            ->map(fn (EventRegistration $registration): ?string => $registration->event?->start_at === null
                ? null
                : $this->bucket($registration->event->start_at))
            ->filter()
            ->countBy()
            ->sortDesc();

        $bucket = $counts->keys()->first();

        return is_string($bucket) ? $bucket : null;
    }

    private function storedBucket(User $user): ?string
    {
        $bucket = $user->preferred_bucket;

        return is_string($bucket) && array_key_exists($bucket, RecommendationConstant::BUCKET_LABELS)
            ? $bucket
            : null;
    }

    /**
     * @param  Collection<int, int>|array<int, int>  $eventIds
     * @return Collection<int|string, mixed>
     */
    private function recentCounts(Collection|array $eventIds, Carbon $now): Collection
    {
        if ($eventIds instanceof Collection) {
            $eventIds = $eventIds->all();
        }

        if ($eventIds === []) {
            return collect();
        }

        return EventRegistration::query()
            ->selectRaw('event_id, COUNT(*) as recent_count')
            ->whereIn('event_id', $eventIds)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->where('registered_at', '>=', $now->copy()->subDays(RecommendationConstant::TREND_DAYS))
            ->groupBy('event_id')
            ->pluck('recent_count', 'event_id');
    }

    private function reason(
        Event $event,
        int $historyScore,
        bool $fromInterest,
        bool $timeMatch,
        bool $timeFromHistory,
        string $bucket,
        int $recent,
        bool $fromSociety = false,
    ): string {
        $category = $event->category?->name;

        if ($historyScore > 0 && $timeMatch && filled($category)) {
            return __('You usually go to :category events in the :bucket.', [
                'category' => $category,
                'bucket' => $bucket,
            ]);
        }

        if ($historyScore > 0 && filled($category)) {
            return __('You have signed up for :category before.', [
                'category' => $category,
            ]);
        }

        if ($fromInterest && filled($category)) {
            return __(RecommendationConstant::REASON_INTEREST).' '.$category.'.';
        }

        if ($timeMatch && ! $timeFromHistory) {
            return __('This is in the :bucket, the time you picked.', [
                'bucket' => $bucket,
            ]);
        }

        if ($timeMatch) {
            return __('This is in the :bucket, when you usually attend.', [
                'bucket' => $bucket,
            ]);
        }

        if ($fromSociety && filled($event->society?->name)) {
            return __(RecommendationConstant::REASON_SOCIETY).' '.$event->society->name.'.';
        }

        if ($recent >= RecommendationConstant::TREND_MIN) {
            return __(RecommendationConstant::REASON_TREND);
        }

        return __(RecommendationConstant::REASON_SOON);
    }
}
