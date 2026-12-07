<?php

namespace App\Services;

use App\Constants\RecommendationConstant;
use App\Constants\RoleConstant;
use App\Models\EventCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class OnboardingService
{
    public function needsOnboarding(User $user): bool
    {
        if ($user->onboarded_at !== null) {
            return false;
        }

        if ($user->hasRole(RoleConstant::ROLE_ADMIN) || $user->hasRole(RoleConstant::ROLE_ORGANIZER)) {
            return false;
        }

        return true;
    }

    /**
     * @param  list<int>  $categoryIds
     */
    public function complete(User $user, array $categoryIds, ?string $bucket): void
    {
        $allowed = EventCategory::query()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $picked = array_values(array_unique(array_map('intval', $categoryIds)));
        $picked = array_values(array_filter($picked, fn (int $id): bool => in_array($id, $allowed, true)));

        $bucket = in_array($bucket, [
            RecommendationConstant::BUCKET_MORNING,
            RecommendationConstant::BUCKET_AFTERNOON,
            RecommendationConstant::BUCKET_EVENING,
            RecommendationConstant::BUCKET_NIGHT,
        ], true) ? $bucket : null;

        $user->forceFill([
            'interest_category_ids' => $picked,
            'preferred_bucket' => $bucket,
            'onboarded_at' => Carbon::now('UTC'),
        ])->save();
    }

    /**
     * @return Collection<int, EventCategory>
     */
    public function categories(): Collection
    {
        return EventCategory::query()->orderBy('name')->get();
    }
}
