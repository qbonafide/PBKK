<?php

namespace App\Policies;

use App\Models\Presensi;
use App\Models\User;

class PresensiPolicy
{
    /** Karyawan hanya melihat presensinya sendiri; admin melihat semua. */
    public function view(User $user, Presensi $presensi): bool
    {
        return $user->isAdmin() || $user->karyawan?->id === $presensi->karyawan_id;
    }

    public function koreksi(User $user, Presensi $presensi): bool
    {
        return $user->isAdmin();
    }
}
