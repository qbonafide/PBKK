@php use App\Support\Format; @endphp
<x-layout::karyawan judul="Izin">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 mt-2">
        <h1 class="m-0">Izin dan cuti</h1>
        <a href="{{ route('karyawan.izin.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i>Ajukan izin</a>
    </div>

    <section class="pk-panel mb-4" aria-labelledby="judul-cuti">
        <h2 id="judul-cuti" class="h3 mb-2">Sisa cuti {{ $sisa }} dari {{ $jatah }} hari</h2>
        <div class="pk-bar" role="img" aria-label="Terpakai {{ $jatah - $sisa }} hari, sisa {{ $sisa }} hari">
            <span class="pk-bar__isi" style="width: {{ $jatah > 0 ? round(($jatah - $sisa) / $jatah * 100, 1) : 0 }}%"></span>
        </div>
        <p class="pk-small pk-muted mt-2 mb-0">Jatah cuti tahunan {{ today()->year }}. Yang dihitung hanya hari kerja.</p>
    </section>

    <section aria-labelledby="judul-pengajuan">
        <h2 id="judul-pengajuan">Pengajuan kamu</h2>
        @if ($pengajuan->isEmpty())
            <x-empty-state pesan="Belum ada pengajuan. Ajukan izin kalau kamu perlu libur." ikon="envelope-paper">
                <a href="{{ route('karyawan.izin.create') }}" class="btn btn-outline-primary">Ajukan izin</a>
            </x-empty-state>
        @else
            <div class="pk-panel py-1">
                @foreach ($pengajuan as $p)
                    <article class="pk-izin-item">
                        <div class="pk-izin-item__atas">
                            <div>
                                <h3>{{ $p->jenis->label() }} · <span class="tnum">{{ Format::rentangTanggal($p->tanggal_mulai, $p->tanggal_selesai) }}</span></h3>
                                <p>{{ $p->jumlah_hari_kerja }} hari kerja · diajukan {{ Format::tanggalPendek($p->created_at) }}</p>
                            </div>
                            <x-badge-status :status="$p->status" />
                        </div>
                        <p>{{ $p->alasan }}</p>
                        @if ($p->lampiran)
                            <p><a href="{{ route('lampiran.unduh', $p) }}" target="_blank" rel="noopener"><i class="bi bi-paperclip" aria-hidden="true"></i> Lihat lampiran</a></p>
                        @endif
                        @if ($p->catatan_admin)
                            <div class="pk-catatan {{ $p->status->value === 'ditolak' ? 'pk-catatan--bad' : 'pk-catatan--info' }}">
                                <strong>Catatan admin:</strong> {{ $p->catatan_admin }}
                            </div>
                        @endif
                        @can('batalkan', $p)
                            <form method="POST" action="{{ route('karyawan.izin.batalkan', $p) }}" class="mt-2"
                                  data-konfirmasi="Batalkan pengajuan {{ mb_strtolower($p->jenis->label()) }} {{ Format::rentangTanggal($p->tanggal_mulai, $p->tanggal_selesai) }}?">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-link pk-link-bahaya p-0">Batalkan pengajuan</button>
                            </form>
                        @endcan
                    </article>
                @endforeach
            </div>
            <div class="mt-3">{{ $pengajuan->links() }}</div>
        @endif
    </section>
</x-layout::karyawan>
