<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'aktif',
        'wajib_ganti_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'aktif' => 'boolean',
            'wajib_ganti_password' => 'boolean',
        ];
    }

    public function karyawan(): HasOne
    {
        return $this->hasOne(Karyawan::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isKaryawan(): bool
    {
        return $this->role === Role::Karyawan;
    }

    /** Nama pendek untuk sapaan, mis. "Rani". */
    public function namaDepan(): string
    {
        return strtok($this->name, ' ') ?: $this->name;
    }

    public function inisial(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }

    /**
     * Hapus sesi tersimpan milik user ini (driver session database), kecuali sesi yang disebut.
     * Dipakai setelah password diganti atau diatur ulang supaya perangkat lain ikut keluar.
     */
    public function keluarkanSesi(?string $kecuali = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->id)
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->delete();

        // Token "ingat saya" lama juga tidak berlaku lagi.
        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }
}
