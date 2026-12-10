<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Membuat akun admin pertama di server produksi tanpa menjalankan seeder demo. */
class BuatAdmin extends Command
{
    protected $signature = 'presensiku:buat-admin';

    protected $description = 'Buat akun admin baru (untuk server produksi)';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Nama admin'),
            'email' => $this->ask('Email admin'),
            'password' => $this->secret('Password (min. 12 karakter, huruf besar-kecil, angka)'),
        ];
        $data['password_confirmation'] = $this->secret('Ulangi password');

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => Role::Admin,
            'aktif' => true,
            'wajib_ganti_password' => false,
        ]);

        $this->info("Admin {$data['email']} dibuat.");

        return self::SUCCESS;
    }
}
