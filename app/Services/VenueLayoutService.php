<?php

namespace App\Services;

use App\Constants\VenueConstant;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Types\VenueLayout;
use App\Types\VenueZone;

class VenueLayoutService
{
    public function layoutFor(Event $event): VenueLayout
    {
        $capacity = max(1, (int) $event->capacity);
        $filled = $event->registrations()
            ->where('status', RegistrationStatus::Registered)
            ->count();
        $cols = $this->columnCount($capacity);
        $rows = (int) ceil($capacity / $cols);
        $fillRatio = min(100, (int) round(($filled / $capacity) * 100));

        return new VenueLayout(
            rows: $rows,
            cols: $cols,
            filledSeats: $filled,
            capacity: $capacity,
            zones: [
                new VenueZone(VenueConstant::ZONE_STAGE, VenueConstant::LABEL_STAGE, 10, 8, 80, 14, 20),
                new VenueZone(VenueConstant::ZONE_SEATING, VenueConstant::LABEL_SEATING, 10, 28, 80, 48, $fillRatio),
                new VenueZone(VenueConstant::ZONE_FOYER, VenueConstant::LABEL_FOYER, 10, 80, 80, 12, 12),
            ],
        );
    }

    /**
     * @return array{rows: int, cols: int, filledSeats: int, capacity: int, zones: list<array{id: string, label: string, x: int, y: int, width: int, height: int, heat: int}>}
     */
    public function toPayload(Event $event): array
    {
        return $this->layoutFor($event)->toArray();
    }

    private function columnCount(int $capacity): int
    {
        $guess = (int) ceil(sqrt($capacity));

        return max(VenueConstant::MIN_COLS, min(VenueConstant::MAX_COLS, $guess));
    }
}
