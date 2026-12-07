<?php

namespace App\Filament\Widgets;

use App\Constants\PulseConstant;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getPollingInterval(): ?string
    {
        return PulseConstant::POLL_SECONDS.'s';
    }

    protected function getStats(): array
    {
        $totalEvents = Event::query()->count();
        $totalRegistrations = EventRegistration::query()->count();
        $totalAttendances = Attendance::query()->whereNotNull('checked_in_at')->count();
        $attendanceRate = $totalRegistrations > 0
            ? round(($totalAttendances / $totalRegistrations) * 100, 1)
            : 0.0;
        $activeUsers = User::query()
            ->whereHas('registrations')
            ->count();

        return [
            Stat::make('Total events', (string) $totalEvents)
                ->description('All events in the system')
                ->icon('heroicon-o-calendar-days')
                ->color('primary'),
            Stat::make('Registrations', (string) $totalRegistrations)
                ->description('Total event sign-ups')
                ->icon('heroicon-o-ticket')
                ->color('success'),
            Stat::make('Attendance rate', $attendanceRate.'%')
                ->description("{$totalAttendances} checked in")
                ->icon('heroicon-o-qr-code')
                ->color('info'),
            Stat::make('Active users', (string) $activeUsers)
                ->description('Users with registrations')
                ->icon('heroicon-o-users')
                ->color('warning'),
        ];
    }
}
