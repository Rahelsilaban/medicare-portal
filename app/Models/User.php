<?php

namespace App\Models;

use App\Enums\OtpPurpose;
use App\Enums\Role;
use App\Notifications\EmailOtpNotification;
use App\Services\OtpService;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'phone'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, MustVerifyEmailTrait, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'phone' => 'encrypted',
        ];
    }

    public function hasRole(Role $role): bool
    {
        return $this->role === $role;
    }

    public function sendEmailVerificationNotification(): void
    {
        $code = app(OtpService::class)->issue(
            $this,
            OtpPurpose::VerifyEmail
        );

        $this->notify(new EmailOtpNotification($code));
    }

    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }
}
