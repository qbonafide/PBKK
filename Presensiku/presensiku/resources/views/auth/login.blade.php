<x-layout::auth judul="Masuk">
    <div class="pk-auth__kotak">
        <span class="pk-brand"><span class="pk-brand__tanda" aria-hidden="true"></span>Presensiku</span>
        <h1>Masuk</h1>
        <p>Pakai email dan password yang diberikan admin.</p>

        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" inputmode="email" autocomplete="username" autofocus
                       value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror required>
                <x-field-error nama="email" />
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="pk-sandi">
                    <input id="password" name="password" type="password" autocomplete="current-password"
                           class="form-control @error('password') is-invalid @enderror"
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror required>
                    <button type="button" data-tampil-sandi="password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                </div>
                <x-field-error nama="password" />
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="ingat" id="ingat" value="1" @checked(old('ingat'))>
                <label class="form-check-label pk-small" for="ingat">Ingat saya di perangkat ini</label>
            </div>
            <button type="submit" class="btn btn-primary w-100 pk-aksi-utama">Masuk</button>
        </form>
    </div>
</x-layout::auth>
