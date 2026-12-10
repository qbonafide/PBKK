@php $baru = ! $shift->exists; $jam = fn ($t) => $t ? substr($t, 0, 5) : null; @endphp
<x-layout::admin :judul="$baru ? 'Tambah shift' : 'Ubah shift'">
    <a href="{{ route('admin.shift.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Shift</a>
    <div class="pk-judul-hal"><h1>{{ $baru ? 'Tambah shift' : 'Ubah shift' }}</h1></div>
    <section class="pk-panel pk-form-admin">
        <form method="POST" action="{{ $baru ? route('admin.shift.store') : route('admin.shift.update', $shift) }}" novalidate>
            @csrf
            @unless ($baru) @method('PUT') @endunless
            <x-ringkasan-error />
            <div class="mb-3">
                <label for="nama" class="form-label">Nama</label>
                <input id="nama" name="nama" maxlength="50" value="{{ old('nama', $shift->nama) }}" class="form-control @error('nama') is-invalid @enderror">
                <x-field-error nama="nama" />
            </div>
            <div class="row g-3 mb-4">
                <div class="col-sm-4">
                    <label for="jam_masuk" class="form-label">Jam masuk</label>
                    <input id="jam_masuk" name="jam_masuk" type="time" value="{{ old('jam_masuk', $jam($shift->jam_masuk)) }}" class="form-control @error('jam_masuk') is-invalid @enderror">
                    <x-field-error nama="jam_masuk" />
                </div>
                <div class="col-sm-4">
                    <label for="jam_pulang" class="form-label">Jam pulang</label>
                    <input id="jam_pulang" name="jam_pulang" type="time" value="{{ old('jam_pulang', $jam($shift->jam_pulang)) }}" class="form-control @error('jam_pulang') is-invalid @enderror">
                    <x-field-error nama="jam_pulang" />
                </div>
                <div class="col-sm-4">
                    <label for="toleransi_menit" class="form-label">Toleransi (menit)</label>
                    <input id="toleransi_menit" name="toleransi_menit" type="number" inputmode="numeric" min="0" max="120" value="{{ old('toleransi_menit', $shift->toleransi_menit) }}" class="form-control @error('toleransi_menit') is-invalid @enderror">
                    <x-field-error nama="toleransi_menit" />
                </div>
            </div>
            <div class="d-flex gap-3 align-items-center">
                <button type="submit" class="btn btn-primary">{{ $baru ? 'Tambah shift' : 'Simpan perubahan' }}</button>
                <a href="{{ route('admin.shift.index') }}" class="pk-small fw-semibold">Batal</a>
            </div>
        </form>
    </section>
</x-layout::admin>
