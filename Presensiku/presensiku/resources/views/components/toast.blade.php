{{-- Toast dari flash session. Diumumkan lewat aria-live="polite", hilang setelah 4 s (admin.js / app.js). --}}
<div class="pk-toast-wadah" aria-live="polite" aria-atomic="true">
    @if (session('sukses'))
        <div class="pk-toast" role="status"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>{{ session('sukses') }}</span></div>
    @endif
    @if (session('gagal'))
        <div class="pk-toast pk-toast--gagal" role="status"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>{{ session('gagal') }}</span></div>
    @endif
</div>
