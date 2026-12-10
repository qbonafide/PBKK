@php use App\Support\Format; @endphp
<x-layout::karyawan judul="Profil">
    <div class="pk-identitas">
        <span class="pk-avatar" aria-hidden="true">{{ $user->inisial() }}</span>
        <div>
            <h1>{{ $user->name }}</h1>
            <p>{{ $karyawan->jabatan->nama }} · {{ $karyawan->departemen->nama }}</p>
        </div>
    </div>

    @if (session('peringatan') || $user->wajib_ganti_password)
        <div class="pk-catatan pk-catatan--warn mb-4" role="alert">
            {{ session('peringatan', 'Ganti password awal kamu dulu sebelum mulai memakai Presensiku.') }}
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-6">
            <section class="pk-panel h-100" aria-labelledby="judul-data">
                <h2 id="judul-data" class="pk-panel__judul">Data diri</h2>
                <dl class="pk-dl mb-4">
                    <dt>Email</dt><dd>{{ $user->email }}</dd>
                    <dt>NIP</dt><dd class="tnum">{{ $karyawan->nip }}</dd>
                    <dt>Departemen</dt><dd>{{ $karyawan->departemen->nama }}</dd>
                    <dt>Jabatan</dt><dd>{{ $karyawan->jabatan->nama }}</dd>
                    <dt>Shift</dt><dd>{{ $karyawan->shift->nama }} <span class="tnum">{{ Format::jamShift($karyawan->shift->jam_masuk) }}–{{ Format::jamShift($karyawan->shift->jam_pulang) }}</span></dd>
                    <dt>Bergabung</dt><dd>{{ Format::tanggalTanpaHari($karyawan->tanggal_bergabung) }}</dd>
                </dl>
                <form method="POST" action="{{ route('karyawan.profil.update') }}" novalidate>
                    @csrf
                    @method('PATCH')
                    <label for="no_hp" class="form-label">Nomor HP</label>
                    <div class="d-flex gap-2 align-items-start">
                        <div class="flex-grow-1">
                            <input type="tel" inputmode="tel" autocomplete="tel" id="no_hp" name="no_hp" value="{{ old('no_hp', $karyawan->no_hp) }}"
                                   class="form-control @error('no_hp') is-invalid @enderror" @error('no_hp') aria-invalid="true" aria-describedby="no_hp-error" @enderror>
                            <x-field-error nama="no_hp" />
                        </div>
                        <button type="submit" class="btn btn-outline-primary">Simpan</button>
                    </div>
                    <p class="form-text mb-0">Data lain hanya bisa diubah admin.</p>
                </form>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="pk-panel h-100" aria-labelledby="judul-sandi">
                <h2 id="judul-sandi" class="pk-panel__judul">Ganti password</h2>
                <form method="POST" action="{{ route('karyawan.profil.password') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="password_lama" class="form-label">Password saat ini</label>
                        <input type="password" id="password_lama" name="password_lama" autocomplete="current-password"
                               class="form-control @error('password_lama') is-invalid @enderror" @error('password_lama') aria-invalid="true" aria-describedby="password_lama-error" @enderror>
                        <x-field-error nama="password_lama" />
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password baru</label>
                        <div class="pk-sandi">
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" aria-describedby="password-bantuan @error('password') password-error @enderror">
                            <button type="button" data-tampil-sandi="password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                        <div id="password-bantuan" class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                        <x-field-error nama="password" />
                    </div>
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan password</button>
                </form>
            </section>
        </div>
    </div>
</x-layout::karyawan>
