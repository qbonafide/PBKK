@php $baru = ! $karyawan->exists; @endphp
<x-layout::admin :judul="$baru ? 'Tambah karyawan' : 'Ubah karyawan'">
    <a href="{{ $baru ? route('admin.karyawan.index') : route('admin.karyawan.show', $karyawan) }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ $baru ? 'Karyawan' : $karyawan->user->name }}</a>
    <div class="pk-judul-hal">
        <div>
            <h1>{{ $baru ? 'Tambah karyawan' : 'Ubah karyawan' }}</h1>
            @if ($baru)<p>Akun login dibuat sekaligus. Password awal ditampilkan sekali setelah disimpan.</p>@endif
        </div>
    </div>

    <section class="pk-panel pk-form-admin">
        <form method="POST" action="{{ $baru ? route('admin.karyawan.store') : route('admin.karyawan.update', $karyawan) }}" novalidate>
            @csrf
            @unless ($baru) @method('PUT') @endunless
            <x-ringkasan-error />

            <h2 class="h3 mb-3">Akun</h2>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nama lengkap</label>
                    <input id="name" name="name" autocomplete="off" value="{{ old('name', $karyawan->user?->name) }}" class="form-control @error('name') is-invalid @enderror">
                    <x-field-error nama="name" />
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" inputmode="email" autocomplete="off" value="{{ old('email', $karyawan->user?->email) }}" class="form-control @error('email') is-invalid @enderror">
                    <x-field-error nama="email" />
                </div>
            </div>

            <h2 class="h3 mb-3">Data karyawan</h2>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="nip" class="form-label">NIP</label>
                    <input id="nip" name="nip" inputmode="numeric" value="{{ old('nip', $karyawan->nip) }}" class="form-control @error('nip') is-invalid @enderror">
                    <x-field-error nama="nip" />
                </div>
                <div class="col-md-6">
                    <label for="no_hp" class="form-label">Nomor HP <span class="pk-muted fw-normal">(opsional)</span></label>
                    <input id="no_hp" name="no_hp" type="tel" inputmode="tel" value="{{ old('no_hp', $karyawan->no_hp) }}" class="form-control @error('no_hp') is-invalid @enderror">
                    <x-field-error nama="no_hp" />
                </div>
                <div class="col-md-4">
                    <label for="departemen_id" class="form-label">Departemen</label>
                    <select id="departemen_id" name="departemen_id" class="form-select @error('departemen_id') is-invalid @enderror">
                        <option value="">Pilih</option>
                        @foreach ($departemen as $d)
                            <option value="{{ $d->id }}" @selected(old('departemen_id', $karyawan->departemen_id) == $d->id)>{{ $d->nama }}</option>
                        @endforeach
                    </select>
                    <x-field-error nama="departemen_id" />
                </div>
                <div class="col-md-4">
                    <label for="jabatan_id" class="form-label">Jabatan</label>
                    <select id="jabatan_id" name="jabatan_id" class="form-select @error('jabatan_id') is-invalid @enderror">
                        <option value="">Pilih</option>
                        @foreach ($jabatan as $j)
                            <option value="{{ $j->id }}" @selected(old('jabatan_id', $karyawan->jabatan_id) == $j->id)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                    <x-field-error nama="jabatan_id" />
                </div>
                <div class="col-md-4">
                    <label for="shift_id" class="form-label">Shift</label>
                    <select id="shift_id" name="shift_id" class="form-select @error('shift_id') is-invalid @enderror">
                        <option value="">Pilih</option>
                        @foreach ($shift as $s)
                            <option value="{{ $s->id }}" @selected(old('shift_id', $karyawan->shift_id) == $s->id)>{{ $s->nama }} ({{ \App\Support\Format::jamShift($s->jam_masuk) }}–{{ \App\Support\Format::jamShift($s->jam_pulang) }})</option>
                        @endforeach
                    </select>
                    <x-field-error nama="shift_id" />
                </div>
                <div class="col-md-6">
                    <label for="tanggal_bergabung" class="form-label">Tanggal bergabung</label>
                    <input id="tanggal_bergabung" name="tanggal_bergabung" type="date" value="{{ old('tanggal_bergabung', $karyawan->tanggal_bergabung?->toDateString()) }}" class="form-control @error('tanggal_bergabung') is-invalid @enderror">
                    <x-field-error nama="tanggal_bergabung" />
                </div>
                <div class="col-md-6">
                    <label for="jatah_cuti" class="form-label">Jatah cuti per tahun (hari)</label>
                    <input id="jatah_cuti" name="jatah_cuti" type="number" inputmode="numeric" min="0" max="60" value="{{ old('jatah_cuti', $karyawan->jatah_cuti) }}" class="form-control @error('jatah_cuti') is-invalid @enderror">
                    <x-field-error nama="jatah_cuti" />
                </div>
            </div>

            <div class="d-flex gap-3 align-items-center">
                <button type="submit" class="btn btn-primary">{{ $baru ? 'Tambah karyawan' : 'Simpan perubahan' }}</button>
                <a href="{{ $baru ? route('admin.karyawan.index') : route('admin.karyawan.show', $karyawan) }}" class="pk-small fw-semibold">Batal</a>
            </div>
        </form>
    </section>
</x-layout::admin>
