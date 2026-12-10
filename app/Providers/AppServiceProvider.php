<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('otp-send', fn (Request $request) => Limit::perMinutes(15, 3)->by(
            $request->user()?->id ?: $request->ip()
        )
        );

        RateLimiter::for('otp-verify', fn (Request $request) => Limit::perMinute(10)->by(
            $request->user()?->id ?: $request->ip()
        )
        );

        ResetPassword::createUrlUsing(fn ($user, string $token) => config('app.url').'/reset-password?token='.$token.'&email='.urlencode($user->email)
        );
    }
}
