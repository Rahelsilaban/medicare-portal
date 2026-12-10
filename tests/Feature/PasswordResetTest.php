<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'SECRET_HIDDEN_IN_SHARED_VIEW';

    private function requestResetToken(User $user): string
    {
        Notification::fake();

        $this->postJson(route('password.email'), ['email' => $user->email])->assertOk();

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        return $token;
    }

    private function resetPayload(User $user, string $token): array
    {
        return [
            'token' => $token,
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ];
    }

    #[Test]
    public function reset_link_is_sent_to_registered_email(): void
    {
        $user = User::factory()->create();

        $this->assertNotEmpty($this->requestResetToken($user));
    }

    #[Test]
    public function reset_token_is_stored_as_hash(): void
    {
        $user = User::factory()->create();
        $token = $this->requestResetToken($user);

        $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

        $this->assertNotSame($token, $stored);
        $this->assertTrue(Hash::check($token, $stored));
    }

    #[Test]
    public function reset_link_points_to_spa_page(): void
    {
        $user = User::factory()->create();
        $token = $this->requestResetToken($user);

        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user, $token) {
            $url = $n->toMail($user)->actionUrl;

            return str_contains($url, '/reset-password?token='.$token)
                && str_contains($url, urlencode($user->email));
        });
    }

    #[Test]
    public function password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create();
        $token = $this->requestResetToken($user);

        $this->postJson(route('password.update'), $this->resetPayload($user, $token))->assertOk();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    #[Test]
    public function invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->requestResetToken($user);

        $this->postJson(route('password.update'), $this->resetPayload($user, 'token-palsu'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertFalse(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    #[Test]
    public function token_expires_after_sixty_minutes(): void
    {
        $user = User::factory()->create();
        $token = $this->requestResetToken($user);

        $this->travel(61)->minutes();

        $this->postJson(route('password.update'), $this->resetPayload($user, $token))->assertStatus(422);
    }

    #[Test]
    public function token_cannot_be_used_twice(): void
    {
        $user = User::factory()->create();
        $token = $this->requestResetToken($user);

        $this->postJson(route('password.update'), $this->resetPayload($user, $token))->assertOk();
        $this->postJson(route('password.update'), $this->resetPayload($user, $token))->assertStatus(422);
    }

    #[Test]
    public function unknown_email_sends_nothing(): void
    {
        Notification::fake();

        $this->postJson(route('password.email'), ['email' => 'tidak.terdaftar@example.test']);

        Notification::assertNothingSent();
    }

    #[Test]
    public function second_request_within_sixty_seconds_is_throttled(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson(route('password.email'), ['email' => $user->email])->assertOk();
        $this->postJson(route('password.email'), ['email' => $user->email])->assertStatus(422);

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }
}
