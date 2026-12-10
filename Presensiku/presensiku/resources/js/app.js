import 'bootstrap/js/dist/dropdown';
import { siapkan } from './bersama';

/**
 * Jam berjalan di beranda. Waktu awal dari server (data-server-ms); JS hanya
 * menambahkan selisih detik yang berlalu. Jam ini hanya tampilan, tidak pernah dikirim ke server (R-2).
 */
function jamBerjalan() {
    const el = document.querySelector('[data-jam]');
    if (!el) return;
    const selisih = Number(el.dataset.serverMs) - Date.now();
    const utama = el.querySelector('[data-jam-utama]');
    const detik = el.querySelector('[data-jam-detik]');
    const fmt = new Intl.DateTimeFormat('id-ID', {
        timeZone: el.dataset.zona || 'Asia/Jakarta',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    let hariAwal = null;
    const tik = () => {
        const sekarang = new Date(Date.now() + selisih);
        const bagian = Object.fromEntries(fmt.formatToParts(sekarang).map((p) => [p.type, p.value]));
        utama.textContent = `${bagian.hour}.${bagian.minute}`;
        detik.textContent = bagian.second;
        // Lewat tengah malam: muat ulang supaya status hari baru dihitung server.
        const hari = sekarang.toLocaleDateString('id-ID', { timeZone: el.dataset.zona });
        if (hariAwal && hari !== hariAwal) window.location.reload();
        hariAwal = hari;
    };
    tik();
    setInterval(tik, 1000);
}

/**
 * Teks hidup di form pengajuan: "3 hari kerja. Sisa cuti setelah ini: 6 hari."
 * Daftar hari kerja dikirim server (KalenderKerja); server tetap menghitung ulang saat simpan.
 */
function hitunganIzin() {
    const form = document.querySelector('[data-form-izin]');
    if (!form) return;
    const hariKerja = new Set(JSON.parse(form.dataset.hariKerja || '[]'));
    const tersedia = Number(form.dataset.cutiTersedia);
    const keluaran = form.querySelector('[data-hidup]');
    const mulai = form.querySelector('[name="tanggal_mulai"]');
    const selesai = form.querySelector('[name="tanggal_selesai"]');
    const lampiranWajib = form.querySelector('[data-lampiran-ket]');

    const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const perbarui = () => {
        const jenis = form.querySelector('[name="jenis"]:checked')?.value;
        selesai.min = mulai.value;
        if (!mulai.value || !selesai.value || selesai.value < mulai.value) {
            keluaran.textContent = 'Pilih tanggal mulai dan selesai untuk melihat jumlah hari kerja.';
            return;
        }
        let n = 0;
        for (let d = new Date(`${mulai.value}T00:00:00`); iso(d) <= selesai.value; d.setDate(d.getDate() + 1)) {
            if (hariKerja.has(iso(d))) n++;
        }
        let teks = n === 0 ? 'Rentang ini tidak berisi hari kerja.' : `${n} hari kerja.`;
        if (jenis === 'cuti' && n > 0) {
            const sisa = tersedia - n;
            teks += sisa >= 0 ? ` Sisa cuti setelah ini: ${sisa} hari.` : ` Sisa cuti kamu ${tersedia} hari, kurang ${-sisa} hari.`;
        }
        keluaran.textContent = teks;
        if (lampiranWajib) lampiranWajib.hidden = !(jenis === 'sakit' && n > 1);
    };
    form.addEventListener('input', perbarui);
    form.addEventListener('change', perbarui);
    perbarui();
}

document.addEventListener('DOMContentLoaded', () => {
    siapkan();
    jamBerjalan();
    hitunganIzin();
});
