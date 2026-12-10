<x-layout::karyawan judul="Ajukan izin">
    <a href="{{ route('karyawan.izin.index') }}" class="d-inline-flex align-items-center gap-1 pk-small fw-semibold text-decoration-none mt-2"><i class="bi bi-arrow-left" aria-hidden="true"></i>Izin dan cuti</a>
    <h1 class="mt-2 mb-4">Ajukan izin</h1>

    <form method="POST" action="{{ route('karyawan.izin.store') }}" enctype="multipart/form-data" class="pk-form" novalidate
          data-form-izin data-hari-kerja='@json($hariKerja)' data-cuti-tersedia="{{ $tersedia }}">
        @csrf
        <x-ringkasan-error />

        <fieldset class="mb-4">
            <legend class="form-label">Jenis</legend>
            <div class="pk-segmen" id="jenis">
                @foreach (\App\Enums\JenisIzin::cases() as $j)
                    <input type="radio" name="jenis" id="jenis-{{ $j->value }}" value="{{ $j->value }}" @checked(old('jenis', 'izin') === $j->value)>
                    <label for="jenis-{{ $j->value }}">{{ $j->label() }}</label>
                @endforeach
            </div>
            <x-field-error nama="jenis" />
        </fieldset>

        <div class="row g-3">
            <div class="col-lg-6">
                <label for="tanggal_mulai" class="form-label">Tanggal mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', today()->toDateString()) }}"
                       class="form-control @error('tanggal_mulai') is-invalid @enderror" @error('tanggal_mulai') aria-invalid="true" aria-describedby="tanggal_mulai-error" @enderror required>
                <x-field-error nama="tanggal_mulai" />
            </div>
            <div class="col-lg-6">
                <label for="tanggal_selesai" class="form-label">Tanggal selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', today()->toDateString()) }}"
                       class="form-control @error('tanggal_selesai') is-invalid @enderror" @error('tanggal_selesai') aria-invalid="true" aria-describedby="tanggal_selesai-error" @enderror required>
                <x-field-error nama="tanggal_selesai" />
            </div>
        </div>
        <p class="pk-hidup" data-hidup aria-live="polite">Sisa cuti kamu {{ $sisa }} hari.</p>
        <p class="form-text mb-4">Izin dan cuti paling cepat untuk hari ini. Sakit boleh diajukan sampai 7 hari ke belakang. Rentang maksimal 14 hari.</p>

        <div class="mb-4">
            <label for="alasan" class="form-label">Alasan</label>
            <textarea id="alasan" name="alasan" maxlength="500" rows="4"
                      class="form-control @error('alasan') is-invalid @enderror" aria-describedby="alasan-bantuan @error('alasan') alasan-error @enderror" required>{{ old('alasan') }}</textarea>
            <div id="alasan-bantuan" class="form-text">10 sampai 500 karakter.</div>
            <x-field-error nama="alasan" />
        </div>

        <div class="mb-4">
            <label for="lampiran" class="form-label">Lampiran <span class="pk-muted fw-normal">(opsional)</span></label>
            <input type="file" id="lampiran" name="lampiran" accept=".jpg,.jpeg,.png,.pdf"
                   class="form-control @error('lampiran') is-invalid @enderror" aria-describedby="lampiran-bantuan @error('lampiran') lampiran-error @enderror">
            <div id="lampiran-bantuan" class="form-text">JPG, PNG, atau PDF, maksimal 2 MB.
                <span data-lampiran-ket hidden><strong>Sakit lebih dari 1 hari kerja wajib melampirkan surat dokter.</strong></span>
            </div>
            <x-field-error nama="lampiran" />
        </div>

        <button type="submit" class="btn btn-primary pk-aksi-utama">Kirim pengajuan</button>
    </form>
</x-layout::karyawan>
