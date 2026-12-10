<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function issue(User $user, OtpPurpose $purpose): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($user, $purpose, $code) {
            // kode lama yang belum dipakai langsung dimatikan
            OtpCode::where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            OtpCode::create([
                'user_id' => $user->id,
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);
        });

        return $code;
    }

    public function verify(User $user, OtpPurpose $purpose, string $code): bool
    {
        return DB::transaction(function () use ($user, $purpose, $code) {
            $otp = OtpCode::where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp || $otp->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('attempts');

                return false;
            }

            $otp->forceFill(['used_at' => now()])->save();

            return true;
        });
    }
}
