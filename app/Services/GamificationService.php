<?php

namespace App\Services;

use App\Constants\GamificationConstant;
use App\Enums\BadgeType;
use App\Enums\RegistrationStatus;
use App\Constants\DashboardConstant;
use App\Models\Attendance;
use App\Models\Feedback;
use App\Models\User;
use App\Models\UserBadge;
use App\Types\LevelSnapshot;
use App\Types\StreakSnapshot;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    public function awardPoints(User $user, int $points, string $reason): void
    {
        if ($points === 0) {
            return;
        }

        DB::transaction(function () use ($user, $points): void {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $lockedUser->points = (int) $lockedUser->points + $points;
            $lockedUser->save();
        });

        $this->evaluateBadges($user->fresh() ?? $user);
    }

    public function levelFor(User $user): LevelSnapshot
    {
        $points = max(0, (int) $user->points);
        $floors = GamificationConstant::LEVEL_FLOORS;
        $level = 1;

        foreach ($floors as $candidate => $floor) {
            if ($points >= $floor) {
                $level = (int) $candidate;
            }
        }

        $floor = $floors[$level];
        $ceiling = $floors[$level + 1] ?? $floor;
        $span = $ceiling - $floor;
        $percent = $span <= 0
            ? 100
            : (int) min(100, round((($points - $floor) / $span) * 100));

        return new LevelSnapshot(
            level: $level,
            label: __(GamificationConstant::LEVEL_NAMES[$level]),
            points: $points,
            floor: $floor,
            ceiling: $ceiling,
            percent: $percent,
        );
    }

    public function streakFor(User $user): StreakSnapshot
    {
        $days = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->orderByDesc('checked_in_at')
            ->get(['checked_in_at'])
            ->map(fn (Attendance $row): string => $row->checked_in_at?->timezone('UTC')->toDateString() ?? '')
            ->filter()
            ->unique()
            ->values();

        if ($days->isEmpty()) {
            return new StreakSnapshot(0, DashboardConstant::LABEL_STREAK_EMPTY);
        }

        $cursor = Carbon::now('UTC')->startOfDay();
        $streak = 0;

        if ($days->first() !== $cursor->toDateString() && $days->first() !== $cursor->copy()->subDay()->toDateString()) {
            return new StreakSnapshot(0, DashboardConstant::LABEL_STREAK_EMPTY);
        }

        if ($days->first() === $cursor->copy()->subDay()->toDateString()) {
            $cursor->subDay();
        }

        foreach ($days as $day) {
            if ($day !== $cursor->toDateString()) {
                break;
            }

            $streak++;
            $cursor->subDay();
        }

        return new StreakSnapshot($streak, DashboardConstant::streakDays($streak));
    }

    public function evaluateBadges(User $user): void
    {
        $attendanceCount = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->count();

        $feedbackCount = Feedback::query()
            ->where('user_id', $user->id)
            ->count();

        $earlyBirdCount = $user->registrations()
            ->where('status', RegistrationStatus::Registered)
            ->whereHas('event', function ($query): void {
                $query->whereColumn('event_registrations.registered_at', '<', 'events.start_at');
            })
            ->count();

        $this->awardBadgeIfEligible(
            $user,
            BadgeType::BronzeAttendee,
            $attendanceCount >= GamificationConstant::BADGE_BRONZE_ATTENDEE_THRESHOLD
        );

        $this->awardBadgeIfEligible(
            $user,
            BadgeType::SilverAttendee,
            $attendanceCount >= GamificationConstant::BADGE_SILVER_ATTENDEE_THRESHOLD
        );

        $this->awardBadgeIfEligible(
            $user,
            BadgeType::GoldAttendee,
            $attendanceCount >= GamificationConstant::BADGE_GOLD_ATTENDEE_THRESHOLD
        );

        $this->awardBadgeIfEligible(
            $user,
            BadgeType::FeedbackChampion,
            $feedbackCount >= GamificationConstant::BADGE_FEEDBACK_CHAMPION_THRESHOLD
        );

        $this->awardBadgeIfEligible(
            $user,
            BadgeType::EarlyBird,
            $earlyBirdCount >= GamificationConstant::BADGE_EARLY_BIRD_THRESHOLD
        );
    }

    private function awardBadgeIfEligible(User $user, BadgeType $badgeType, bool $eligible): void
    {
        if (! $eligible) {
            return;
        }

        $exists = UserBadge::query()
            ->where('user_id', $user->id)
            ->where('badge_type', $badgeType)
            ->exists();

        if ($exists) {
            return;
        }

        UserBadge::query()->create([
            'user_id' => $user->id,
            'badge_type' => $badgeType,
            'awarded_at' => Carbon::now('UTC'),
        ]);
    }
}
