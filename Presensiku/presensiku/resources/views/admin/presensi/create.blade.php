<x-layout::admin judul="Tambah presensi manual">
    <a href="{{ route('admin.presensi.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Data presensi</a>
    <div class="pk-judul-hal">
        <div>
            <h1>Tambah presensi manual</h1>
            <p>Untuk karyawan yang lupa check in. Tercatat sebagai koreksi admin.</p>
        </div>
    </div>

    <section class="pk-panel pk-form-admin">
        <form method="POST" action="{{ route('admin.presensi.store') }}" novalidate>
            @csrf
            <x-ringkasan-error />
            <div class="mb-3">
                <label for="karyawan_id" class="form-label">Karyawan</label>
                <select id="karyawan_id" name="karyawan_id" class="form-select @error('karyawan_id') is-invalid @enderror">
                    <option value="">Pilih karyawan</option>
                    @foreach ($karyawan as $k)
                        <option value="{{ $k->id }}" @selected(old('karyawan_id', $pilih) == $k->id)>{{ $k->user->name }} · {{ $k->nip }}</option>
                    @endforeach
                </select>
                <x-field-error nama="karyawan_id" />
            </div>
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <label for="tanggal" class="form-label">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" max="{{ today()->toDateString() }}" value="{{ old('tanggal', $tanggal ?? today()->toDateString()) }}"
                           class="form-control @error('tanggal') is-invalid @enderror">
                    <x-field-error nama="tanggal" />
                </div>
                <div class="col-sm-4">
                    <label for="jam_masuk" class="form-label">Jam masuk</label>
                    <input type="time" id="jam_masuk" name="jam_masuk" value="{{ old('jam_masuk') }}" class="form-control @error('jam_masuk') is-invalid @enderror">
                    <x-field-error nama="jam_masuk" />
                </div>
                <div class="col-sm-4">
                    <label for="jam_keluar" class="form-label">Jam keluar <span class="pk-muted fw-normal">(opsional)</span></label>
                    <input type="time" id="jam_keluar" name="jam_keluar" value="{{ old('jam_keluar') }}" class="form-control @error('jam_keluar') is-invalid @enderror">
                    <x-field-error nama="jam_keluar" />
                </div>
            </div>
            <div class="mb-4">
                <label for="alasan_koreksi" class="form-label">Alasan</label>
                <textarea id="alasan_koreksi" name="alasan_koreksi" rows="3" maxlength="255" class="form-control @error('alasan_koreksi') is-invalid @enderror">{{ old('alasan_koreksi') }}</textarea>
                <x-field-error nama="alasan_koreksi" />
            </div>
            <div class="d-flex gap-3 align-items-center">
                <button type="submit" class="btn btn-primary">Simpan presensi</button>
                <a href="{{ route('admin.presensi.index') }}" class="pk-small fw-semibold">Batal</a>
            </div>
        </form>
    </section>
</x-layout::admin>
