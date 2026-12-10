@php $baru = ! $departemen->exists; @endphp
<x-layout::admin :judul="$baru ? 'Tambah departemen' : 'Ubah departemen'">
    <a href="{{ route('admin.departemen.index') }}" class="pk-kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i>Departemen</a>
    <div class="pk-judul-hal"><h1>{{ $baru ? 'Tambah departemen' : 'Ubah departemen' }}</h1></div>
    <section class="pk-panel pk-form-admin">
        <form method="POST" action="{{ $baru ? route('admin.departemen.store') : route('admin.departemen.update', $departemen) }}" novalidate>
            @csrf
            @unless ($baru) @method('PUT') @endunless
            <x-ringkasan-error />
            <div class="row g-3 mb-4">
                <div class="col-sm-4">
                    <label for="kode" class="form-label">Kode</label>
                    <input id="kode" name="kode" maxlength="10" value="{{ old('kode', $departemen->kode) }}" class="form-control text-uppercase @error('kode') is-invalid @enderror" aria-describedby="kode-bantuan">
                    <div id="kode-bantuan" class="form-text">Singkat, mis. GDG.</div>
                    <x-field-error nama="kode" />
                </div>
                <div class="col-sm-8">
                    <label for="nama" class="form-label">Nama</label>
                    <input id="nama" name="nama" maxlength="100" value="{{ old('nama', $departemen->nama) }}" class="form-control @error('nama') is-invalid @enderror">
                    <x-field-error nama="nama" />
                </div>
            </div>
            <div class="d-flex gap-3 align-items-center">
                <button type="submit" class="btn btn-primary">{{ $baru ? 'Tambah departemen' : 'Simpan perubahan' }}</button>
                <a href="{{ route('admin.departemen.index') }}" class="pk-small fw-semibold">Batal</a>
            </div>
        </form>
    </section>
</x-layout::admin>
