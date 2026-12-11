<?php

namespace App\Support;

use RuntimeException;

final class BlindIndex
{
    public static function nik(string $nik): string
    {
        $key = config('medicare.blind_index_key');

        if (blank($key)) {
            throw new RuntimeException('BLIND_INDEX_KEY belum di-set.');
        }

        return hash_hmac('sha256', preg_replace('/\D/', '', $nik), $key);
    }
}
