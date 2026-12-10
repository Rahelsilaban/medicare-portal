<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EmailOtpController extends Controller
{
    public function send(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email sudah terverifikasi.'], 409);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Kode verifikasi sudah dikirim.'], 202);
    }

    public function verify(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email sudah terverifikasi.'], 409);
        }

        if (! $otp->verify($user, OtpPurpose::VerifyEmail, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode salah, kedaluwarsa, atau sudah terlalu banyak percobaan.',
            ]);
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return response()->json(['message' => 'Email berhasil diverifikasi.']);
    }
}
