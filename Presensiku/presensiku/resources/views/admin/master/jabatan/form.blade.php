@php $baru = ! $jabatan->exists; @endphp
<x-layout::admin :judul="$baru ? 'Tambah jabatan' : 'Ubah jabatan'">
    <a href="{{ route('admin.jabatan.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Jabatan</a>
    <div class="pk-judul-hal"><h1>{{ $baru ? 'Tambah jabatan' : 'Ubah jabatan' }}</h1></div>
    <section class="pk-panel pk-form-admin">
        <form method="POST" action="{{ $baru ? route('admin.jabatan.store') : route('admin.jabatan.update', $jabatan) }}" novalidate>
            @csrf
            @unless ($baru) @method('PUT') @endunless
            <x-ringkasan-error />
            <div class="mb-4">
                <label for="nama" class="form-label">Nama</label>
                <input id="nama" name="nama" maxlength="100" value="{{ old('nama', $jabatan->nama) }}" class="form-control @error('nama') is-invalid @enderror">
                <x-field-error nama="nama" />
            </div>
            <div class="d-flex gap-3 align-items-center">
                <button type="submit" class="btn btn-primary">{{ $baru ? 'Tambah jabatan' : 'Simpan perubahan' }}</button>
                <a href="{{ route('admin.jabatan.index') }}" class="pk-small fw-semibold">Batal</a>
            </div>
        </form>
    </section>
</x-layout::admin>
