import 'bootstrap/js/dist/dropdown';
import 'bootstrap/js/dist/collapse';
import Tooltip from 'bootstrap/js/dist/tooltip';
import {
    Chart, LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip as ChartTooltip, Filler,
} from 'chart.js';
import { siapkan } from './bersama';

Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, ChartTooltip, Filler);

/** Toggle sidenav (dari scripts.js SB Admin). */
function sidenav() {
    const tombol = document.getElementById('sidebarToggle');
    if (!tombol) return;
    tombol.addEventListener('click', (e) => {
        e.preventDefault();
        document.body.classList.toggle('sb-sidenav-toggled');
        tombol.setAttribute('aria-expanded', document.body.classList.contains('sb-sidenav-toggled') ? 'true' : 'false');
    });
}

function tooltip() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new Tooltip(el));
}

const css = (nama) => getComputedStyle(document.documentElement).getPropertyValue(nama).trim();

/** Grafik kehadiran 14 hari kerja: satu seri, garis deep 2 px, titik hanya saat hover. */
function grafik() {
    const kanvas = document.getElementById('grafikKehadiran');
    if (!kanvas) return;
    const data = JSON.parse(kanvas.dataset.grafik);
    Chart.defaults.font.family = css('--pk-font');
    Chart.defaults.color = css('--pk-muted');
    new Chart(kanvas, {
        type: 'line',
        data: {
            labels: data.label,
            datasets: [{
                label: 'Kehadiran',
                data: data.nilai,
                borderColor: css('--pk-deep'),
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 5,
                pointHitRadius: 16,
                pointBackgroundColor: css('--pk-deep'),
                tension: 0.25,
                fill: false,
            }],
        },
        options: {
            maintainAspectRatio: false,
            animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 300 },
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: css('--pk-ink'),
                    displayColors: false,
                    callbacks: { label: (c) => `${String(c.parsed.y).replace('.', ',')}% hadir` },
                },
            },
            scales: {
                y: {
                    min: 0, max: 100,
                    ticks: { stepSize: 25, callback: (v) => `${v}%` },
                    grid: { color: css('--pk-line') },
                    border: { display: false },
                },
                x: { grid: { display: false }, border: { color: css('--pk-line') } },
            },
        },
    });
}

/** Polling log presensi tiap 30 detik; baris baru disorot sekali. */
function pollingLog() {
    const wadah = document.querySelector('[data-log-url]');
    if (!wadah) return;
    const tbody = wadah.querySelector('tbody');
    const komposisi = document.querySelector('[data-komposisi]');
    const diperbarui = document.querySelector('[data-diperbarui]');
    const kunci = (tr) => `${tr.dataset.id}:${tr.dataset.versi}`;
    let dikenal = new Set([...tbody.querySelectorAll('tr[data-id]')].map(kunci));

    const ambil = async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(wadah.dataset.logUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            tbody.innerHTML = json.log;
            if (komposisi) komposisi.innerHTML = json.komposisi;
            if (diperbarui) diperbarui.textContent = json.diperbarui;
            const baru = new Set();
            tbody.querySelectorAll('tr[data-id]').forEach((tr) => {
                const k = kunci(tr);
                if (!dikenal.has(k)) tr.classList.add('is-baru');
                baru.add(k);
            });
            dikenal = baru;
        } catch {
            // Jaringan putus: coba lagi di putaran berikutnya.
        }
    };
    setInterval(ambil, 30000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) ambil(); });
}

/** Form tolak: tampilkan field catatan dulu sebelum mengirim (I-6). */
function formTinjau() {
    document.querySelectorAll('[data-buka-tolak]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const target = document.getElementById(tombol.dataset.bukaTolak);
            target.hidden = false;
            target.querySelector('textarea')?.focus();
            tombol.hidden = true;
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    siapkan();
    sidenav();
    tooltip();
    grafik();
    pollingLog();
    formTinjau();
});
