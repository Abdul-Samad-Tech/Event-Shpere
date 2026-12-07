<?php

namespace App\Services;

use App\Constants\CapacityAdvisorConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Types\CapacityAdvice;
use Carbon\Carbon;

class CapacityAdvisorService
{
    public function advise(int $categoryId, int $requestedCapacity): CapacityAdvice
    {
        $safeRequested = max(1, $requestedCapacity);
        $history = Event::query()
            ->where('event_category_id', $categoryId)
            ->whereIn('status', [EventStatus::Approved, EventStatus::Completed])
            ->get(['id', 'capacity']);

        $sampleSize = $history->count();

        $noShow = $this->noShowRate($categoryId);

        if ($sampleSize < CapacityAdvisorConstant::MIN_HISTORY) {
            $reason = 'Not enough past events in this category yet. Start with your requested size and add a waitlist.';

            return $this->advice($safeRequested, CapacityAdvisorConstant::LABEL_LOW, $reason, $sampleSize, $noShow);
        }

        $fillRates = [];
        $capacities = [];

        foreach ($history as $event) {
            $cap = max(1, (int) $event->capacity);
            $capacities[] = $cap;
            $registered = EventRegistration::query()
                ->where('event_id', $event->id)
                ->where('status', RegistrationStatus::Registered)
                ->count();
            $fillRates[] = $registered / $cap;
        }

        $avgFill = array_sum($fillRates) / count($fillRates);
        $medianCapacity = $this->median($capacities);
        $blended = (int) round(($safeRequested + $medianCapacity) / 2);

        if ($avgFill >= 0.9) {
            $blended = (int) round($blended * 1.15);
        } elseif ($avgFill <= 0.4) {
            $blended = (int) round($blended * 0.85);
        }

        $confidence = $sampleSize >= 5
            ? CapacityAdvisorConstant::LABEL_HIGH
            : CapacityAdvisorConstant::LABEL_MEDIUM;
        $percent = (int) round($avgFill * 100);

        $reason = 'Past '.$sampleSize.' events in this category filled about '.$percent.'% of seats (median room size '.$medianCapacity.').';

        return $this->advice(max(1, $blended), $confidence, $reason, $sampleSize, $noShow);
    }

    /**
     * @return array{rate: float, registered: int, missed: int}|null
     */
    private function noShowRate(int $categoryId): ?array
    {
        $endedIds = Event::query()
            ->where('event_category_id', $categoryId)
            ->whereIn('status', [EventStatus::Approved, EventStatus::Completed])
            ->where('end_at', '<', Carbon::now('UTC'))
            ->pluck('id');

        if ($endedIds->isEmpty()) {
            return null;
        }

        $registered = EventRegistration::query()
            ->whereIn('event_id', $endedIds)
            ->where('status', RegistrationStatus::Registered)
            ->count();

        if ($registered === 0) {
            return null;
        }

        $checkedIn = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($endedIds): void {
                $query->whereIn('event_id', $endedIds)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->count();

        return [
            'rate' => max(0, $registered - $checkedIn) / $registered,
            'registered' => $registered,
            'missed' => max(0, $registered - $checkedIn),
        ];
    }

    /**
     * @param  array{rate: float, registered: int, missed: int}|null  $noShow
     */
    private function advice(int $suggested, string $confidence, string $reason, int $sampleSize, ?array $noShow): CapacityAdvice
    {
        $suggested = max(1, $suggested);
        $rate = $noShow['rate'] ?? null;
        $overbook = $suggested;

        if ($rate === null) {
            $reason .= ' Check-in history is not available yet, so this does not add extra seats for no-shows.';
        } elseif ($rate < CapacityAdvisorConstant::NO_SHOW_QUIET) {
            $reason .= ' Almost everyone who registers for similar events checks in, so there is no need to overbook.';
        } else {
            $showRate = max(CapacityAdvisorConstant::MIN_SHOW_RATE, 1 - $rate);
            $overbook = max($suggested, (int) ceil($suggested / $showRate));
            $percent = (int) round($rate * 100);
            $reason .= ' About '.$percent.'% of registered people in finished events did not check in. Listing '.$overbook.' seats instead of '.$suggested.' usually still fills the room.';
        }

        return new CapacityAdvice(
            suggestedCapacity: $suggested,
            confidenceLabel: $confidence,
            reason: $reason,
            sampleSize: $sampleSize,
            noShowRate: $rate,
            overbookCapacity: $overbook,
        );
    }

    /**
     * @param  list<int>  $values
     */
    private function median(array $values): int
    {
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        if ($count % 2 === 1) {
            return $values[$middle];
        }

        return (int) round(($values[$middle - 1] + $values[$middle]) / 2);
    }
}
