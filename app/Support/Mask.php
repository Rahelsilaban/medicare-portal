<?php

namespace App\Support;

final class Mask
{
    public static function middle(?string $value, int $start = 4, int $end = 4): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $length = strlen($value);

        if ($length <= $start + $end) {
            return str_repeat('*', $length);
        }

        return substr($value, 0, $start).str_repeat('*', $length - $start - $end).substr($value, -$end);
    }
}
