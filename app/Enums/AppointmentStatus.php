<?php

namespace App\Enums;
use App\Enums\AppointmentStatus;

enum AppointmentStatus: string
{
    case Booked = 'booked';
    case CheckedIn = 'checked_in';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function isActive(): bool
    {
        return in_array($this, [self::Booked, self::CheckedIn, self::InProgress], true);
    }
}