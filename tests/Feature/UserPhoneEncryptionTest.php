<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserPhoneEncryptionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function phone_is_stored_encrypted_in_database(): void
    {
        $user = User::factory()->create(['phone' => '081234567890']);

        $raw = DB::table('users')->where('id', $user->id)->value('phone');

        $this->assertNotSame('081234567890', $raw);
        $this->assertSame('081234567890', $user->fresh()->phone);
    }

    #[Test]
    public function phone_is_not_exposed_by_api_user(): void
    {
        Sanctum::actingAs(User::factory()->create(['phone' => '081234567890']));

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonMissing(['phone' => '081234567890']);
    }
}
