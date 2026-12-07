<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Registered = 'registered';
    case Waitlisted = 'waitlisted';
    case Offered = 'offered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered',
            self::Waitlisted => 'On the waitlist',
            self::Offered => 'Seat offered',
            self::Cancelled => 'Cancelled',
        };
    }
}
