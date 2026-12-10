/**
 * Perilaku kecil yang dipakai kedua sisi. Tanpa jQuery.
 */

/** Tombol submit dinonaktifkan + spinner saat request berjalan (R-9, cegah double submit). */
export function kunciSubmit() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.bebas !== undefined) return;
        if (form.dataset.terkirim) {
            e.preventDefault();
            return;
        }
        form.dataset.terkirim = '1';
        const tombol = e.submitter || form.querySelector('[type="submit"]');
        if (tombol) {
            tombol.disabled = true;
            tombol.setAttribute('aria-busy', 'true');
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border';
            spinner.setAttribute('aria-hidden', 'true');
            tombol.prepend(spinner);
        }
    });
    // Kembali lewat tombol back browser: buka kunci lagi.
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('form[data-terkirim]').forEach((f) => {
            delete f.dataset.terkirim;
            f.querySelectorAll('[aria-busy="true"]').forEach((b) => {
                b.disabled = false;
                b.removeAttribute('aria-busy');
                b.querySelector('.spinner-border')?.remove();
            });
        });
    });
}

/** Konfirmasi untuk aksi yang tidak bisa dibatalkan: <form data-konfirmasi="..."> */
export function konfirmasiAksi() {
    document.addEventListener('submit', (e) => {
        const pesan = e.target?.dataset?.konfirmasi;
        if (pesan && !window.confirm(pesan)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }, true);
}

/** Toast hilang setelah 4 detik. */
export function toast() {
    document.querySelectorAll('.pk-toast').forEach((el) => {
        setTimeout(() => {
            el.classList.add('is-hilang');
            setTimeout(() => el.remove(), 250);
        }, 4000);
    });
}

/** Fokus ke ringkasan error setelah submit gagal. */
export function fokusError() {
    const ringkasan = document.querySelector('.pk-ringkasan-error');
    if (ringkasan) {
        ringkasan.focus();
        return;
    }
    document.querySelector('.is-invalid')?.focus();
}

/** Tombol tampilkan/sembunyikan password. */
export function tampilSandi() {
    document.querySelectorAll('[data-tampil-sandi]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const input = document.getElementById(tombol.dataset.tampilSandi);
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.setAttribute('aria-pressed', String(tampil));
            tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            tombol.querySelector('.bi').className = `bi bi-${tampil ? 'eye-slash' : 'eye'}`;
        });
    });
}

export function siapkan() {
    tampilSandi();
    konfirmasiAksi();
    kunciSubmit();
    toast();
    fokusError();
}
