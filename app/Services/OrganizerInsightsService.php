<?php

namespace App\Services;

use App\Constants\AiConstant;
use App\Constants\DashboardConstant;
use App\Constants\CapacityAdvisorConstant;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Feedback;
use App\Types\OrganizerKpis;
use Carbon\Carbon;

class OrganizerInsightsService
{
    public function __construct(
        private readonly CapacityAdvisorService $capacityAdvisor,
    ) {}

    public function kpis(Event $event): OrganizerKpis
    {
        $capacity = max(1, (int) $event->capacity);
        $registered = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Registered)
            ->count();
        $checkedIn = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($event): void {
                $query->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->count();
        $since = Carbon::now('UTC')->subDays(7);
        $recent = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->where('registered_at', '>=', $since)
            ->count();
        $velocity = $recent / 7;
        $fill = $registered / $capacity;
        $checkIn = $registered === 0 ? 0.0 : $checkedIn / $registered;
        $ratings = Feedback::query()->where('event_id', $event->id)->pluck('rating');
        $responses = $ratings->count();
        $average = $responses === 0 ? null : (float) $ratings->avg();
        $tone = $this->tone($average);
        $unopened = $this->unopenedPassCount($event);
        $advice = $this->capacityAdvisor->advise((int) $event->event_category_id, (int) $event->capacity);

        $suggestions = [];

        if ($advice->suggestedCapacity !== (int) $event->capacity) {
            $suggestions[] = [
                'id' => 'apply_capacity',
                'title' => DashboardConstant::LABEL_APPLY_CAPACITY,
                'body' => $advice->reason,
                'action' => 'applySuggestedCapacity',
                'actionLabel' => CapacityAdvisorConstant::LABEL_USE_SUGGESTION.' ('.$advice->suggestedCapacity.')',
                'meta' => ['capacity' => $advice->suggestedCapacity],
            ];
        }

        if ($advice->overbookCapacity > $advice->suggestedCapacity
            && $advice->overbookCapacity !== (int) $event->capacity) {
            $suggestions[] = [
                'id' => 'apply_overbook',
                'title' => DashboardConstant::LABEL_APPLY_OVERBOOK,
                'body' => CapacityAdvisorConstant::LABEL_OVERBOOK.': '.$advice->overbookCapacity.'. '.$advice->confidenceLabel.'.',
                'action' => 'applyOverbookCapacity',
                'actionLabel' => CapacityAdvisorConstant::LABEL_USE_OVERBOOK.' ('.$advice->overbookCapacity.')',
                'meta' => ['capacity' => $advice->overbookCapacity],
            ];
        }

        if ($unopened > 0) {
            $suggestions[] = [
                'id' => 'remind_unopened',
                'title' => DashboardConstant::LABEL_REMIND_UNOPENED,
                'body' => DashboardConstant::unopenedPassBody($unopened),
                'action' => 'remindUnopenedPasses',
                'actionLabel' => DashboardConstant::LABEL_REMIND_ACTION,
                'meta' => ['count' => $unopened],
            ];
        }

        return new OrganizerKpis(
            registrationVelocity: round($velocity, 2),
            registrationVelocityLabel: DashboardConstant::velocityLabel($velocity),
            fillRate: round($fill, 4),
            fillRateLabel: DashboardConstant::percentLabel($fill),
            checkInRate: round($checkIn, 4),
            checkInRateLabel: DashboardConstant::percentLabel($checkIn),
            sentimentTone: $tone,
            sentimentLabel: DashboardConstant::sentimentLabel($tone, $average),
            sentimentResponses: $responses,
            suggestions: $suggestions,
        );
    }

    public function unopenedPassCount(Event $event): int
    {
        return EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Registered)
            ->whereNull('pass_opened_at')
            ->whereDoesntHave('attendance', function ($query): void {
                $query->whereNotNull('checked_in_at');
            })
            ->count();
    }

    public function markPassOpened(EventRegistration $registration): void
    {
        if ($registration->pass_opened_at !== null) {
            return;
        }

        $registration->forceFill([
            'pass_opened_at' => Carbon::now('UTC'),
        ])->save();
    }

    private function tone(?float $average): string
    {
        if ($average === null) {
            return AiConstant::TONE_NONE;
        }

        if ($average >= 4) {
            return AiConstant::TONE_POSITIVE;
        }

        if ($average <= 2.5) {
            return AiConstant::TONE_NEGATIVE;
        }

        return AiConstant::TONE_MIXED;
    }

}
