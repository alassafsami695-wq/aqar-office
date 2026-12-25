<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use Concerns\OfficeOwned;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'is_active',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'office_id', 'remember_token', 'mfa_secret', 'mfa_recovery', 'last_otp',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function getEmailForPasswordReset(): string
    {
        // Laravel uses this value as the lookup key in password_reset_tokens.
        return config('platform.shared')
            ? hash('sha256', \App\Support\Platform::officeId().'|'.strtolower($this->email))
            : $this->email;
    }

    public function sessionVersion(): string
    {
        return hash('sha256', implode('|', [
            $this->getConnection()->getDatabaseName(), $this->id, $this->password,
            $this->role->value, $this->email, $this->mfa_secret, $this->getRememberToken(),
        ]));
    }

    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty(['role', 'is_active', 'password', 'email', 'mfa_secret'])) {
                $user->setRememberToken(\Illuminate\Support\Str::random(60));
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active === true;
    }
}
