<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EmailOtpTest extends TestCase
{
    use RefreshDatabase;

    private function sendOtp(User $user): string
    {
        Notification::fake();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/otp/send')->assertStatus(202);

        $code = null;

        Notification::assertSentTo(
            $user,
            EmailOtpNotification::class,
            function ($n) use (&$code) {
                $code = $n->code;

                return true;
            }
        );

        return $code;
    }

    private function wrongCode(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    #[Test]
    public function registration_sends_otp_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Pasien Dummy',
            'email' => 'pasien@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSuccessful();

        $user = User::where('email', 'pasien@example.test')->firstOrFail();

        Notification::assertSentTo($user, EmailOtpNotification::class);

        $this->assertDatabaseHas('otp_codes', [
            'user_id' => $user->id,
            'purpose' => 'verify_email',
        ]);
    }

    #[Test]
    public function otp_is_stored_as_hash_not_plain_text(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->sendOtp($user);

        $hash = OtpCode::where('user_id', $user->id)
            ->value('code_hash');

        $this->assertNotSame($code, $hash);
        $this->assertTrue(Hash::check($code, $hash));
    }

    #[Test]
    public function correct_code_verifies_email(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->sendOtp($user);

        $this->postJson('/api/v1/auth/otp/verify', [
            'code' => $code,
        ])->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    #[Test]
    public function wrong_code_is_rejected_and_counted(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->sendOtp($user);

        $this->postJson('/api/v1/auth/otp/verify', [
            'code' => $this->wrongCode($code),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');

        $this->assertSame(
            1,
            OtpCode::where('user_id', $user->id)->value('attempts')
        );
    }

    #[Test]
    public function code_is_locked_after_five_wrong_attempts(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->sendOtp($user);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/otp/verify', [
                'code' => $this->wrongCode($code),
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/otp/verify', [
            'code' => $code,
        ])->assertStatus(422);

        $this->assertNull($user->fresh()->email_verified_at);
    }

    #[Test]
    public function expired_code_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->sendOtp($user);

        $this->travel(11)->minutes();

        $this->postJson('/api/v1/auth/otp/verify', [
            'code' => $code,
        ])->assertStatus(422);
    }

    #[Test]
    public function resend_is_limited_to_three_per_fifteen_minutes(): void
    {
        Notification::fake();

        Sanctum::actingAs(User::factory()->unverified()->create());

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/auth/otp/send')
                ->assertStatus(202);
        }

        $this->postJson('/api/v1/auth/otp/send')
            ->assertStatus(429);
    }
}
