<?php

namespace App\Policies;

use App\Enums\StatusIzin;
use App\Models\PengajuanIzin;
use App\Models\User;

class PengajuanIzinPolicy
{
    public function view(User $user, PengajuanIzin $pengajuan): bool
    {
        return $user->isAdmin() || $this->milik($user, $pengajuan);
    }

    /** Lampiran hanya untuk pemilik dan admin. */
    public function unduhLampiran(User $user, PengajuanIzin $pengajuan): bool
    {
        return $pengajuan->lampiran !== null && $this->view($user, $pengajuan);
    }

    /** I-4: hanya pemilik, selama masih menunggu. */
    public function batalkan(User $user, PengajuanIzin $pengajuan): bool
    {
        return $this->milik($user, $pengajuan) && $pengajuan->status === StatusIzin::Menunggu;
    }

    public function tinjau(User $user, PengajuanIzin $pengajuan): bool
    {
        return $user->isAdmin();
    }

    private function milik(User $user, PengajuanIzin $pengajuan): bool
    {
        return $user->karyawan !== null && $user->karyawan->id === $pengajuan->karyawan_id;
    }
}
