@php $baru = ! $hariLibur->exists; @endphp
<x-layout::admin :judul="$baru ? 'Tambah hari libur' : 'Ubah hari libur'">
    <a href="{{ route('admin.hari-libur.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Hari libur</a>
    <div class="pk-judul-hal"><h1>{{ $baru ? 'Tambah hari libur' : 'Ubah hari libur' }}</h1></div>
    <section class="pk-panel pk-form-admin">
        <form method="POST" action="{{ $baru ? route('admin.hari-libur.store') : route('admin.hari-libur.update', $hariLibur) }}" novalidate>
            @csrf
            @unless ($baru) @method('PUT') @endunless
            <x-ringkasan-error />
            <div class="row g-3 mb-4">
                <div class="col-sm-5">
                    <label for="tanggal" class="form-label">Tanggal</label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', $hariLibur->tanggal?->toDateString()) }}" class="form-control @error('tanggal') is-invalid @enderror">
                    <x-field-error nama="tanggal" />
                </div>
                <div class="col-sm-7">
                    <label for="keterangan" class="form-label">Keterangan</label>
                    <input id="keterangan" name="keterangan" maxlength="150" value="{{ old('keterangan', $hariLibur->keterangan) }}" class="form-control @error('keterangan') is-invalid @enderror">
                    <x-field-error nama="keterangan" />
                </div>
            </div>
            <div class="d-flex gap-3 align-items-center">
                <button type="submit" class="btn btn-primary">{{ $baru ? 'Tambah hari libur' : 'Simpan perubahan' }}</button>
                <a href="{{ route('admin.hari-libur.index') }}" class="pk-small fw-semibold">Batal</a>
            </div>
        </form>
    </section>
</x-layout::admin>
