<?php

namespace App\Types;

final class VenueZone
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly int $x,
        public readonly int $y,
        public readonly int $width,
        public readonly int $height,
        public readonly int $heat,
    ) {
    }

    /**
     * @return array{id: string, label: string, x: int, y: int, width: int, height: int, heat: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'x' => $this->x,
            'y' => $this->y,
            'width' => $this->width,
            'height' => $this->height,
            'heat' => $this->heat,
        ];
    }
}
