<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Karyawan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Mengisi data demo di server (master data, 12 karyawan, presensi 30 hari kerja, pengajuan izin)
 * tanpa membuat admin baru dan tanpa password "password".
 */
class DataDemo extends Command
{
    protected $signature = 'presensiku:data-demo';

    protected $description = 'Isi data demo di server memakai admin yang sudah ada dan password karyawan pilihan sendiri';

    public function handle(): int
    {
        $admin = User::where('role', Role::Admin)->orderBy('id')->first();
        if (! $admin) {
            $this->error('Belum ada akun admin. Jalankan `php artisan presensiku:buat-admin` dulu.');

            return self::FAILURE;
        }

        if (Karyawan::exists()) {
            $this->error('Database sudah berisi data karyawan. Data demo hanya bisa diisi ke database yang masih kosong.');

            return self::FAILURE;
        }

        $data = [
            'password' => $this->secret('Password untuk semua akun karyawan demo (min. 10 karakter, huruf dan angka)'),
        ];
        $data['password_confirmation'] = $this->secret('Ulangi password');

        $validator = Validator::make($data, [
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $seeder = app(DatabaseSeeder::class);
        $seeder->passwordDemo = $data['password'];
        $seeder->adminAda = $admin;
        $seeder->izinkanProduksi = true;

        DB::transaction(fn () => $seeder->setContainer(app())->setCommand($this)->__invoke());

        $this->info('Data demo terisi: '.Karyawan::count().' karyawan. Admin yang dipakai: '.$admin->email);
        $this->line('Akun karyawan contoh: karyawan@presensiku.test (dan nama@presensiku.test lainnya).');

        return self::SUCCESS;
    }
}
