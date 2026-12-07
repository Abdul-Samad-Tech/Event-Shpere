<?php

namespace App\Services;

use App\Constants\DoorOpsConstant;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\DisplayTime;
use App\Types\DoorOpsSnapshot;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DoorOpsService
{
    public function snapshot(Event $event): DoorOpsSnapshot
    {
        $end = Carbon::now('UTC')->startOfMinute();
        $start = $end->copy()->subMinutes(DoorOpsConstant::WINDOW_MINUTES - 1);
        $buckets = array_fill(0, DoorOpsConstant::WINDOW_MINUTES, 0);
        $labels = [];

        for ($index = 0; $index < DoorOpsConstant::WINDOW_MINUTES; $index++) {
            $minute = $start->copy()->addMinutes($index);
            $labels[] = DisplayTime::format($minute, 'g:i');
        }

        $checkedInRows = $this->checkedIn($event);
        $gateCounts = array_fill_keys(DoorOpsConstant::GATES, 0);

        foreach ($checkedInRows as $row) {
            $gate = DoorOpsConstant::normalizeGate($row->gate);
            $gateCounts[$gate]++;

            if ($row->checked_in_at === null || $row->checked_in_at->lt($start)) {
                continue;
            }

            $bucket = intdiv($row->checked_in_at->utc()->getTimestamp() - $start->getTimestamp(), 60);

            if ($bucket >= 0 && $bucket < DoorOpsConstant::WINDOW_MINUTES) {
                $buckets[$bucket]++;
            }
        }

        $recent = array_slice($buckets, -DoorOpsConstant::RATE_WINDOW_MINUTES);
        $rate = round(array_sum($recent) / max(1, count($recent)), 1);
        $registered = $this->registeredCount($event);
        $checkedIn = $checkedInRows->count();
        $waiting = max(0, $registered - $checkedIn);
        $capacity = max(1, (int) $event->capacity);

        return new DoorOpsSnapshot(
            labels: $labels,
            counts: $buckets,
            ratePerMinute: $rate,
            queueLabel: $this->queueLabel($waiting, $rate),
            gates: $this->gates($gateCounts),
            alerts: $this->alerts($event, $registered, $capacity, $waiting, $rate),
            checkedIn: $checkedIn,
            waiting: $waiting,
            capacity: (int) $event->capacity,
        );
    }

    /**
     * @return array{id: string, label: string, queueLabel: string, count: int}
     */
    public function suggestedGate(Event $event): array
    {
        $snapshot = $this->snapshot($event);
        $best = null;

        foreach ($snapshot->gates as $gate) {
            if ($best === null
                || (int) $gate['count'] < (int) $best['count']
                || ((int) $gate['count'] === (int) $best['count']
                    && array_search($gate['id'], DoorOpsConstant::GATES, true) < array_search($best['id'], DoorOpsConstant::GATES, true))) {
                $best = $gate;
            }
        }

        $best ??= [
            'id' => DoorOpsConstant::GATE_MAIN,
            'label' => DoorOpsConstant::LABEL_MAIN,
            'count' => 0,
        ];
        $share = (int) ceil($snapshot->waiting / max(1, count(DoorOpsConstant::GATES)));

        return [
            'id' => (string) $best['id'],
            'label' => (string) $best['label'],
            'queueLabel' => $this->queueLabel($share, $snapshot->ratePerMinute),
            'count' => (int) $best['count'],
        ];
    }

    /**
     * @return Collection<int, Attendance>
     */
    private function checkedIn(Event $event): Collection
    {
        return Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($event): void {
                $query->where('event_id', $event->id);
            })
            ->get(['id', 'gate', 'checked_in_at']);
    }

    private function registeredCount(Event $event): int
    {
        return EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Registered)
            ->count();
    }

    private function queueLabel(int $waiting, float $rate): string
    {
        if ($waiting === 0) {
            return '0 min';
        }

        if ($rate < DoorOpsConstant::LOW_RATE_PER_MINUTE) {
            return DoorOpsConstant::LABEL_QUEUE_IDLE;
        }

        return DoorOpsConstant::queueMinutes((int) ceil($waiting / $rate));
    }

    /**
     * @param  array<string, int>  $gateCounts
     * @return list<array{id: string, label: string, count: int}>
     */
    private function gates(array $gateCounts): array
    {
        $gates = [];

        foreach (DoorOpsConstant::gateLabels() as $id => $label) {
            $gates[] = [
                'id' => $id,
                'label' => $label,
                'count' => $gateCounts[$id] ?? 0,
            ];
        }

        return $gates;
    }

    /**
     * @return list<string>
     */
    private function alerts(Event $event, int $registered, int $capacity, int $waiting, float $rate): array
    {
        $alerts = [];
        $filled = (int) round(($registered / $capacity) * 100);

        if ($filled >= DoorOpsConstant::CAPACITY_ALERT_PERCENT) {
            $alerts[] = DoorOpsConstant::ALERT_CAPACITY;
        }

        $started = $event->start_at !== null && $event->start_at->lte(Carbon::now('UTC'));
        $open = $event->end_at === null || $event->end_at->gte(Carbon::now('UTC'));

        if ($started && $open && $waiting > 0 && $rate < DoorOpsConstant::LOW_RATE_PER_MINUTE) {
            $alerts[] = DoorOpsConstant::ALERT_LOW_RATE;
        }

        return $alerts;
    }
}
