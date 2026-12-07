<?php

namespace App\Exports;

use App\Constants\DoorOpsConstant;
use App\Models\Attendance;
use App\Models\Event;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AttendanceExport implements FromCollection, WithHeadings
{
    public function __construct(private readonly Event $event) {}

    public function headings(): array
    {
        return ['Name', 'Email', 'Gate', 'Checked in (UTC)'];
    }

    public function collection(): Collection
    {
        return Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query): void {
                $query->where('event_id', $this->event->id);
            })
            ->with(['registration.user'])
            ->orderBy('checked_in_at')
            ->get()
            ->map(function (Attendance $attendance): array {
                return [
                    (string) ($attendance->registration?->user?->name ?? ''),
                    (string) ($attendance->registration?->user?->email ?? ''),
                    DoorOpsConstant::gateLabel($attendance->gate),
                    $attendance->checked_in_at?->timezone('UTC')->format('Y-m-d H:i:s') ?? '',
                ];
            });
    }
}
