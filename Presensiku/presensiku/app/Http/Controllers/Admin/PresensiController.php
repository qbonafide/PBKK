<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KoreksiPresensiRequest;
use App\Http\Requests\StorePresensiManualRequest;
use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\Presensi;
use App\Services\PresensiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public const STATUS_FILTER = [
        'tepat_waktu' => 'Tepat waktu',
        'terlambat' => 'Terlambat',
        'pulang_cepat' => 'Pulang cepat',
        'tidak_checkout' => 'Tidak check out',
        'dikoreksi' => 'Dikoreksi',
    ];

    public function __construct(private PresensiService $presensi) {}

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'departemen_id' => ['nullable', 'integer'],
            'karyawan_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:'.implode(',', array_keys(self::STATUS_FILTER))],
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);
        $filter['dari'] ??= today()->startOfMonth()->toDateString();
        $filter['sampai'] ??= today()->toDateString();

        $presensi = Presensi::with(['karyawan.user', 'karyawan.departemen', 'karyawan.shift'])
            ->whereDate('tanggal', '>=', $filter['dari'])
            ->whereDate('tanggal', '<=', $filter['sampai'])
            ->when($filter['departemen_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('karyawan', fn ($k) => $k->where('departemen_id', $id)))
            ->when($filter['karyawan_id'] ?? null, fn (Builder $q, $id) => $q->where('karyawan_id', $id))
            ->when($filter['status'] ?? null, fn (Builder $q, $status) => match ($status) {
                'tepat_waktu' => $q->where('status_masuk', 'tepat_waktu'),
                'terlambat' => $q->where('status_masuk', 'terlambat'),
                'pulang_cepat' => $q->where('status_keluar', 'pulang_cepat'),
                'tidak_checkout' => $q->whereNull('jam_keluar')->whereDate('tanggal', '<', today()),
                'dikoreksi' => $q->whereNotNull('dikoreksi_pada'),
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->paginate(20)
            ->withQueryString();

        return view('admin.presensi.index', [
            'presensi' => $presensi,
            'filter' => $filter,
            'departemen' => Departemen::orderBy('nama')->get(),
            'karyawan' => Karyawan::with('user')->get()->sortBy('user.name'),
            'statusFilter' => self::STATUS_FILTER,
        ]);
    }

    public function show(Presensi $presensi): View
    {
        $presensi->load(['karyawan.user', 'karyawan.departemen', 'karyawan.shift', 'korektor']);

        return view('admin.presensi.show', ['presensi' => $presensi]);
    }

    public function koreksi(KoreksiPresensiRequest $request, Presensi $presensi): RedirectResponse
    {
        $this->authorize('koreksi', $presensi);

        $this->presensi->koreksi(
            $presensi,
            $request->validated('jam_masuk'),
            $request->validated('jam_keluar'),
            $request->validated('alasan_koreksi'),
            $request->user(),
        );

        return redirect()->route('admin.presensi.show', $presensi)->with('sukses', 'Presensi dikoreksi');
    }

    public function create(Request $request): View
    {
        return view('admin.presensi.create', [
            'karyawan' => Karyawan::with('user')->aktif()->get()->sortBy('user.name'),
            'pilih' => $request->integer('karyawan_id') ?: null,
            'tanggal' => $request->query('tanggal'),
        ]);
    }

    public function store(StorePresensiManualRequest $request): RedirectResponse
    {
        $presensi = $this->presensi->tambahManual(
            Karyawan::findOrFail($request->validated('karyawan_id')),
            $request->validated('tanggal'),
            $request->validated('jam_masuk'),
            $request->validated('jam_keluar'),
            $request->validated('alasan_koreksi'),
            $request->user(),
        );

        return redirect()->route('admin.presensi.show', $presensi)->with('sukses', 'Presensi ditambahkan');
    }
}
