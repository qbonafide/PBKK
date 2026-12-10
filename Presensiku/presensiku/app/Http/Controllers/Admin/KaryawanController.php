<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\KaryawanRequest;
use App\Models\Departemen;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Shift;
use App\Models\User;
use App\Services\IzinService;
use App\Services\RekapService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'departemen_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:aktif,nonaktif,semua'],
        ]);
        $status = $filter['status'] ?? 'aktif';

        $karyawan = Karyawan::query()
            ->with(['user', 'departemen', 'jabatan', 'shift'])
            ->join('users', 'users.id', '=', 'karyawan.user_id')
            ->select('karyawan.*')
            ->when($filter['q'] ?? null, fn (Builder $q, $cari) => $q->where(fn ($w) => $w
                ->where('users.name', 'like', "%{$cari}%")
                ->orWhere('users.email', 'like', "%{$cari}%")
                ->orWhere('karyawan.nip', 'like', "%{$cari}%")))
            ->when($filter['departemen_id'] ?? null, fn (Builder $q, $id) => $q->where('karyawan.departemen_id', $id))
            ->when($status === 'aktif', fn (Builder $q) => $q->where('users.aktif', true))
            ->when($status === 'nonaktif', fn (Builder $q) => $q->where('users.aktif', false))
            ->orderBy('users.name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.karyawan.index', [
            'karyawan' => $karyawan,
            'filter' => ['status' => $status] + $filter,
            'departemen' => Departemen::orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.karyawan.form', $this->pilihan() + [
            'karyawan' => new Karyawan(['jatah_cuti' => 12, 'tanggal_bergabung' => today()]),
        ]);
    }

    public function store(KaryawanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $password = $this->passwordAwal();

        $karyawan = DB::transaction(function () use ($data, $password) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $password,
                'role' => Role::Karyawan,
                'aktif' => true,
                'wajib_ganti_password' => true,
            ]);

            return $user->karyawan()->create(collect($data)->except(['name', 'email'])->all());
        });

        // Password awal hanya ditampilkan sekali (flash), tidak pernah lagi setelah halaman ditutup.
        return redirect()->route('admin.karyawan.show', $karyawan)
            ->with('sukses', 'Karyawan ditambahkan')
            ->with('password_awal', $password);
    }

    public function show(Karyawan $karyawan, IzinService $izin, RekapService $rekap): View
    {
        $karyawan->load(['user', 'departemen', 'jabatan', 'shift']);

        return view('admin.karyawan.show', [
            'karyawan' => $karyawan,
            'sisaCuti' => $izin->sisaCuti($karyawan, today()->year),
            'hari' => $rekap->harian($karyawan, today()->subDays(13), today(), hanyaHariKerja: true)->reverse()->values(),
            'pengajuan' => $karyawan->pengajuanIzin()->latest()->limit(5)->get(),
        ]);
    }

    public function edit(Karyawan $karyawan): View
    {
        $karyawan->load('user');

        return view('admin.karyawan.form', $this->pilihan() + ['karyawan' => $karyawan]);
    }

    public function update(KaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($karyawan, $data) {
            $karyawan->user->update(['name' => $data['name'], 'email' => $data['email']]);
            $karyawan->update(collect($data)->except(['name', 'email'])->all());
        });

        return redirect()->route('admin.karyawan.show', $karyawan)->with('sukses', 'Perubahan disimpan');
    }

    /** Karyawan tidak dihapus, hanya dinonaktifkan. */
    public function toggleAktif(Karyawan $karyawan): RedirectResponse
    {
        $user = $karyawan->user;
        $user->update(['aktif' => ! $user->aktif]);
        if (! $user->aktif) {
            $user->keluarkanSesi();
        }

        return back()->with('sukses', $user->aktif ? 'Karyawan diaktifkan kembali' : 'Karyawan dinonaktifkan');
    }

    public function resetPassword(Karyawan $karyawan): RedirectResponse
    {
        $password = $this->passwordAwal();
        $karyawan->user->update(['password' => $password, 'wajib_ganti_password' => true]);
        $karyawan->user->keluarkanSesi();

        return redirect()->route('admin.karyawan.show', $karyawan)
            ->with('sukses', 'Password diatur ulang')
            ->with('password_awal', $password);
    }

    /** @return array<string, mixed> */
    private function pilihan(): array
    {
        return [
            'departemen' => Departemen::orderBy('nama')->get(),
            'jabatan' => Jabatan::orderBy('nama')->get(),
            'shift' => Shift::orderBy('jam_masuk')->get(),
        ];
    }

    private function passwordAwal(): string
    {
        return Str::password(10, symbols: false);
    }
}
