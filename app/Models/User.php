<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const ROLE_USER = 'user';

    public const ROLE_PANITIA = 'panitia';

    public const ROLE_ADMIN = 'admin';

    protected $fillable = ['name', 'msisdn', 'hide_name', 'avatar'];

    protected $attributes = [
        'role' => self::ROLE_USER,
        'hide_name' => false,
        'avatar' => null,
        'is_blocked' => false,
        'welcome_bonus_claimed' => false,
    ];

    protected $hidden = ['msisdn', 'remember_token'];

    protected function casts(): array
    {
        return [
            'hide_name' => 'boolean',
            'is_blocked' => 'boolean',
            'welcome_bonus_claimed' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function voteCredits(): HasMany
    {
        return $this->hasMany(VoteCredit::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /** Saldo suara yang masih berlaku. */
    /** Login memakai OTP, tabel users tidak punya kolom password. */
    public function getAuthPassword(): ?string
    {
        return null;
    }

    public function voteBalance(): int
    {
        return (int) $this->voteCredits()->usable()->sum('remaining');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPanitia(): bool
    {
        return $this->role === self::ROLE_PANITIA;
    }

    /** Admin dan panitia punya area sendiri dan tidak memakai halaman pelanggan. */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isPanitia();
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => route('admin.index'),
            self::ROLE_PANITIA => route('panitia.index'),
            default => route('wallet'),
        };
    }

    /** Nama yang aman ditampilkan publik. */
    public function publicName(): string
    {
        return $this->hide_name ? 'Pendukung rahasia' : $this->name;
    }

    /** Nomor tersamar, mis. 0851••••1234 (hanya untuk pemilik akun). */
    public function maskedMsisdn(): string
    {
        $local = '0'.substr($this->msisdn, 2);

        return substr($local, 0, 4).str_repeat('•', max(0, strlen($local) - 8)).substr($local, -4);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: ['?'];

        return mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    }
}
