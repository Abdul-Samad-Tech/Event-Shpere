<?php

namespace App\Filament\Widgets;

use App\Constants\PulseConstant;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class RegistrationsChart extends ChartWidget
{
    protected ?string $heading = 'Registrations (last 30 days)';

    protected static ?int $sort = 2;

    protected function getPollingInterval(): ?string
    {
        return PulseConstant::POLL_SECONDS.'s';
    }

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $labels = [];
        $data = [];

        for ($daysAgo = 29; $daysAgo >= 0; $daysAgo--) {
            $day = Carbon::now('UTC')->subDays($daysAgo)->startOfDay();
            $labels[] = $day->format('M j');
            $data[] = EventRegistration::query()
                ->whereDate('registered_at', $day->toDateString())
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Registrations',
                    'data' => $data,
                    'borderColor' => '#0d9488',
                    'backgroundColor' => 'rgba(13, 148, 136, 0.2)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
