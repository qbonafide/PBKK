@php use App\Support\Format; $k = $pengajuan->karyawan; @endphp
<x-layout::admin judul="Detail pengajuan">
    <a href="{{ route('admin.izin.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Pengajuan izin</a>
    <div class="pk-judul-hal">
        <div>
            <h1>{{ $pengajuan->jenis->label() }} · {{ $k->user->name }}</h1>
            <p>{{ $k->departemen->nama }} · {{ $k->jabatan->nama }} · diajukan {{ Format::waktuLengkap($pengajuan->created_at) }}</p>
        </div>
        <x-badge-status :status="$pengajuan->status" />
    </div>

    <div class="pk-grid-2">
        <section class="pk-panel" aria-labelledby="judul-detail">
            <h2 id="judul-detail" class="pk-panel__judul">Detail pengajuan</h2>
            <dl class="pk-dl mb-4">
                <dt>Tanggal</dt><dd>{{ Format::tanggal($pengajuan->tanggal_mulai) }}@unless ($pengajuan->tanggal_mulai->eq($pengajuan->tanggal_selesai)) sampai {{ Format::tanggal($pengajuan->tanggal_selesai) }}@endunless</dd>
                <dt>Hari kerja</dt><dd>{{ $pengajuan->jumlah_hari_kerja }} hari</dd>
                @if ($pengajuan->jenis->value === 'cuti')
                    <dt>Sisa cuti</dt><dd>{{ $sisaCuti }} dari {{ $k->jatah_cuti }} hari ({{ $pengajuan->tanggal_mulai->year }})</dd>
                @endif
                <dt>Alasan</dt><dd>{{ $pengajuan->alasan }}</dd>
                @if ($pengajuan->peninjau)
                    <dt>Ditinjau</dt><dd>{{ $pengajuan->peninjau->name }}, {{ Format::waktuLengkap($pengajuan->ditinjau_pada) }}</dd>
                @endif
                @if ($pengajuan->catatan_admin)
                    <dt>Catatan admin</dt><dd>{{ $pengajuan->catatan_admin }}</dd>
                @endif
            </dl>

            <h3 class="mb-2">Lampiran</h3>
            @if ($pengajuan->lampiran)
                @php $ext = strtolower(pathinfo($pengajuan->lampiran, PATHINFO_EXTENSION)); @endphp
                @if (in_array($ext, ['jpg', 'jpeg', 'png']))
                    <img src="{{ route('lampiran.unduh', $pengajuan) }}" alt="Lampiran pengajuan {{ mb_strtolower($pengajuan->jenis->label()) }} {{ $k->user->name }}" class="pk-lampiran mb-2" loading="lazy">
                @endif
                <p class="mb-0"><a href="{{ route('lampiran.unduh', $pengajuan) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Buka lampiran ({{ strtoupper($ext) }})</a></p>
            @else
                <p class="pk-small pk-muted mb-0">Tidak ada lampiran.</p>
            @endif

            @if ($riwayat->isNotEmpty())
                <h3 class="mt-4 mb-2">Pengajuan lain dari {{ $k->user->namaDepan() }}</h3>
                <ul class="list-unstyled pk-small mb-0">
                    @foreach ($riwayat as $r)
                        <li class="d-flex justify-content-between gap-2 py-1">
                            <a href="{{ route('admin.izin.show', $r) }}">{{ $r->jenis->label() }} {{ Format::rentangTanggal($r->tanggal_mulai, $r->tanggal_selesai) }}</a>
                            <x-badge-status :status="$r->status" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="pk-panel align-self-start" aria-labelledby="judul-tinjau">
            <h2 id="judul-tinjau" class="pk-panel__judul">Tinjau</h2>
            @if ($pengajuan->status->value !== 'menunggu')
                <p class="pk-small pk-muted mb-0">Pengajuan ini sudah {{ mb_strtolower($pengajuan->status->label()) }}. Status final tidak bisa diubah lagi.</p>
            @else
                @if ($presensiBentrok > 0)
                    <div class="pk-catatan pk-catatan--warn mb-3" role="alert">
                        <strong>Perhatian:</strong> karyawan ini sudah punya {{ $presensiBentrok }} presensi di rentang tanggal ini.
                        Presensi tetap tersimpan dan dihitung sebagai hadir di rekap.
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.izin.setujui', $pengajuan) }}" class="mb-4" novalidate>
                    @csrf
                    @method('PATCH')
                    <label for="catatan-setuju" class="form-label">Catatan <span class="pk-muted fw-normal">(opsional)</span></label>
                    <textarea id="catatan-setuju" name="catatan" rows="2" maxlength="500" class="form-control mb-3">{{ old('catatan') }}</textarea>
                    @if ($presensiBentrok > 0)
                        <div class="form-check mb-3">
                            <input class="form-check-input @error('konfirmasi') is-invalid @enderror" type="checkbox" name="konfirmasi" id="konfirmasi" value="1">
                            <label class="form-check-label pk-small" for="konfirmasi">Saya sudah memeriksa presensinya dan tetap menyetujui</label>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary">Setujui</button>
                </form>

                <div id="tolak">
                    <button type="button" class="btn btn-light" data-buka-tolak="form-tolak" @if ($errors->has('catatan')) hidden @endif>Tolak</button>
                    <form method="POST" action="{{ route('admin.izin.tolak', $pengajuan) }}" id="form-tolak" @unless ($errors->has('catatan') || request()->has('tolak')) hidden @endunless novalidate>
                        @csrf
                        @method('PATCH')
                        <label for="catatan" class="form-label">Alasan penolakan</label>
                        <textarea id="catatan" name="catatan" rows="3" maxlength="500"
                                  class="form-control @error('catatan') is-invalid @enderror" aria-describedby="catatan-bantuan @error('catatan') catatan-error @enderror">{{ old('catatan') }}</textarea>
                        <div id="catatan-bantuan" class="form-text">Wajib diisi. Karyawan akan melihat catatan ini.</div>
                        <x-field-error nama="catatan" />
                        <button type="submit" class="btn btn-danger mt-3">Tolak pengajuan</button>
                    </form>
                </div>
            @endif
        </section>
    </div>
</x-layout::admin>
