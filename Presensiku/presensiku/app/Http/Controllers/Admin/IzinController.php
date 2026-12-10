<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisIzin;
use App\Http\Controllers\Controller;
use App\Http\Requests\SetujuiIzinRequest;
use App\Http\Requests\TolakIzinRequest;
use App\Models\Departemen;
use App\Models\PengajuanIzin;
use App\Services\IzinService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IzinController extends Controller
{
    public const TAB = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];

    public function __construct(private IzinService $izin) {}

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'tab' => ['nullable', Rule::in(array_keys(self::TAB))],
            'jenis' => ['nullable', Rule::enum(JenisIzin::class)],
            'departemen_id' => ['nullable', 'integer'],
        ]);
        $tab = $filter['tab'] ?? 'menunggu';

        $pengajuan = PengajuanIzin::with(['karyawan.user', 'karyawan.departemen', 'peninjau'])
            ->when($tab !== 'semua', fn (Builder $q) => $q->where('status', $tab))
            ->when($filter['jenis'] ?? null, fn (Builder $q, $jenis) => $q->where('jenis', $jenis))
            ->when($filter['departemen_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('karyawan', fn ($k) => $k->where('departemen_id', $id)))
            ->when($tab === 'menunggu', fn (Builder $q) => $q->orderBy('tanggal_mulai'), fn (Builder $q) => $q->orderByDesc('updated_at'))
            ->paginate(20)
            ->withQueryString();

        return view('admin.izin.index', [
            'pengajuan' => $pengajuan,
            'tab' => $tab,
            'tabs' => self::TAB,
            'filter' => $filter,
            'jumlahMenunggu' => PengajuanIzin::where('status', 'menunggu')->count(),
            'departemen' => Departemen::orderBy('nama')->get(),
        ]);
    }

    public function show(PengajuanIzin $pengajuan): View
    {
        $pengajuan->load(['karyawan.user', 'karyawan.departemen', 'karyawan.jabatan', 'peninjau']);

        return view('admin.izin.show', [
            'pengajuan' => $pengajuan,
            'presensiBentrok' => $this->izin->presensiDalamRentang($pengajuan),
            'sisaCuti' => $this->izin->sisaCuti($pengajuan->karyawan, $pengajuan->tanggal_mulai->year),
            'riwayat' => $pengajuan->karyawan->pengajuanIzin()
                ->whereKeyNot($pengajuan->id)
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }

    public function setujui(SetujuiIzinRequest $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        $this->authorize('tinjau', $pengajuan);
        $this->izin->setujui($pengajuan, $request->user(), $request->validated('catatan'), $request->boolean('konfirmasi'));

        return back()->with('sukses', 'Pengajuan disetujui');
    }

    public function tolak(TolakIzinRequest $request, PengajuanIzin $pengajuan): RedirectResponse
    {
        $this->authorize('tinjau', $pengajuan);
        $this->izin->tolak($pengajuan, $request->user(), $request->validated('catatan'));

        return back()->with('sukses', 'Pengajuan ditolak');
    }
}
