@php use App\Support\Format; $status = app(\App\Services\PresensiService::class)->statusHarian($presensi, null, $presensi->tanggal, true); @endphp
<x-layout::admin judul="Detail presensi">
    <a href="{{ route('admin.presensi.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Data presensi</a>
    <div class="pk-judul-hal">
        <div>
            <h1>{{ $presensi->karyawan->user->name }}</h1>
            <p>{{ Format::tanggal($presensi->tanggal) }} · {{ $presensi->karyawan->departemen->nama }}</p>
        </div>
        <x-badge-status :status="$status" />
    </div>

    <div class="pk-grid-2">
        <section class="pk-panel" aria-labelledby="judul-detail">
            <h2 id="judul-detail" class="pk-panel__judul">Detail</h2>
            <div class="pk-slot-grup">
                <x-slot-waktu label="Masuk" :waktu="$presensi->jam_masuk" />
                <x-slot-waktu label="Pulang" :waktu="$presensi->jam_keluar" />
            </div>
            <x-pita-hari :presensi="$presensi" :shift="$presensi->karyawan->shift" :sumbu="true" class="mb-4" />
            <dl class="pk-dl">
                <dt>Shift</dt><dd>{{ $presensi->karyawan->shift->nama }} <span class="tnum">{{ Format::jamShift($presensi->karyawan->shift->jam_masuk) }}–{{ Format::jamShift($presensi->karyawan->shift->jam_pulang) }}</span>, toleransi {{ $presensi->karyawan->shift->toleransi_menit }} menit</dd>
                <dt>Status masuk</dt><dd>{{ $presensi->status_masuk->label() }}@if ($presensi->menit_terlambat), {{ $presensi->menit_terlambat }} menit @endif</dd>
                <dt>Status keluar</dt><dd>{{ $presensi->status_keluar?->label() ?? ($presensi->tidakCheckout() ? 'Tidak check out' : 'Belum check out') }}</dd>
                <dt>Durasi kerja</dt><dd>{{ Format::durasi($presensi->durasiMenit()) }}</dd>
                <dt>IP masuk</dt><dd class="tnum">{{ $presensi->ip_masuk ?? '–' }}</dd>
                <dt>IP keluar</dt><dd class="tnum">{{ $presensi->ip_keluar ?? '–' }}</dd>
                <dt>Perangkat</dt><dd class="pk-muted">{{ $presensi->user_agent ?? '–' }}</dd>
            </dl>

            <h3 class="mt-4 mb-2">Riwayat koreksi</h3>
            @if ($presensi->dikoreksi_pada)
                <div class="pk-catatan pk-catatan--info">
                    Dikoreksi oleh <strong>{{ $presensi->korektor?->name ?? 'admin' }}</strong> pada {{ Format::waktuLengkap($presensi->dikoreksi_pada) }}.<br>
                    Alasan: {{ $presensi->alasan_koreksi }}
                </div>
            @else
                <p class="pk-small pk-muted mb-0">Belum pernah dikoreksi.</p>
            @endif
        </section>

        <section class="pk-panel align-self-start" aria-labelledby="judul-koreksi">
            <h2 id="judul-koreksi" class="pk-panel__judul">Koreksi presensi</h2>
            <form method="POST" action="{{ route('admin.presensi.koreksi', $presensi) }}" novalidate>
                @csrf
                @method('PUT')
                <x-ringkasan-error />
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="jam_masuk" class="form-label">Jam masuk</label>
                        <input type="time" id="jam_masuk" name="jam_masuk" value="{{ old('jam_masuk', $presensi->jam_masuk->format('H:i')) }}"
                               class="form-control @error('jam_masuk') is-invalid @enderror" @error('jam_masuk') aria-describedby="jam_masuk-error" @enderror>
                        <x-field-error nama="jam_masuk" />
                    </div>
                    <div class="col-sm-6">
                        <label for="jam_keluar" class="form-label">Jam keluar</label>
                        <input type="time" id="jam_keluar" name="jam_keluar" value="{{ old('jam_keluar', $presensi->jam_keluar?->format('H:i')) }}"
                               class="form-control @error('jam_keluar') is-invalid @enderror" @error('jam_keluar') aria-describedby="jam_keluar-error" @enderror>
                        <x-field-error nama="jam_keluar" />
                    </div>
                </div>
                <div class="mb-4">
                    <label for="alasan_koreksi" class="form-label">Alasan koreksi</label>
                    <textarea id="alasan_koreksi" name="alasan_koreksi" rows="3" maxlength="255"
                              class="form-control @error('alasan_koreksi') is-invalid @enderror" @error('alasan_koreksi') aria-describedby="alasan_koreksi-error" @enderror>{{ old('alasan_koreksi') }}</textarea>
                    <x-field-error nama="alasan_koreksi" />
                    <div class="form-text">Status terlambat dan pulang cepat dihitung ulang dari jam yang baru.</div>
                </div>
                <button type="submit" class="btn btn-primary">Simpan koreksi</button>
            </form>
        </section>
    </div>
</x-layout::admin>
