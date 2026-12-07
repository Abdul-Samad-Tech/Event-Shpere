<?php

namespace App\Types;

final class VenueLayout
{
    /**
     * @param  list<VenueZone>  $zones
     */
    public function __construct(
        public readonly int $rows,
        public readonly int $cols,
        public readonly int $filledSeats,
        public readonly int $capacity,
        public readonly array $zones,
    ) {
    }

    /**
     * @return array{rows: int, cols: int, filledSeats: int, capacity: int, zones: list<array{id: string, label: string, x: int, y: int, width: int, height: int, heat: int}>}
     */
    public function toArray(): array
    {
        $zones = [];

        foreach ($this->zones as $zone) {
            $zones[] = $zone->toArray();
        }

        return [
            'rows' => $this->rows,
            'cols' => $this->cols,
            'filledSeats' => $this->filledSeats,
            'capacity' => $this->capacity,
            'zones' => $zones,
        ];
    }
}
