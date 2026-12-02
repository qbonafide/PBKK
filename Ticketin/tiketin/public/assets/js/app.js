/* TIKETIN — interaksi global (Alpine.js components) */

window.toast = (message, type = 'success') =>
  window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));

window.rupiah = (n) => 'Rp' + Number(n).toLocaleString('id-ID');

document.addEventListener('alpine:init', () => {
  // Toast stack
  Alpine.data('toaster', () => ({
    items: [],
    push({ message, type }) {
      const t = { id: Date.now() + Math.random(), message, type, show: true };
      this.items.push(t);
      setTimeout(() => (t.show = false), 3200);
      setTimeout(() => (this.items = this.items.filter((i) => i.id !== t.id)), 3600);
    },
  }));

  // Countdown batas pembayaran (default 15 menit sesuai PRD)
  Alpine.data('countdown', (seconds = 900) => ({
    left: seconds,
    init() {
      const t = setInterval(() => {
        if (this.left > 0) this.left--;
        else clearInterval(t);
      }, 1000);
    },
    get mm() { return String(Math.floor(this.left / 60)).padStart(2, '0'); },
    get ss() { return String(this.left % 60).padStart(2, '0'); },
    get urgent() { return this.left < 180; },
  }));

  // Pemilihan tiket di halaman detail acara
  Alpine.data('ticketPicker', (tiers, adminFee = 5000) => ({
    tiers,
    qty: Object.fromEntries(tiers.map((t) => [t.id, 0])),
    inc(t) { if (this.qty[t.id] < Math.min(t.max, t.available)) this.qty[t.id]++; },
    dec(t) { if (this.qty[t.id] > 0) this.qty[t.id]--; },
    get count() { return Object.values(this.qty).reduce((a, b) => a + b, 0); },
    get subtotal() { return this.tiers.reduce((s, t) => s + t.price * this.qty[t.id], 0); },
    get fee() { return this.count > 0 && this.subtotal > 0 ? adminFee : 0; },
    get total() { return this.subtotal + this.fee; },
    get query() {
      return Object.entries(this.qty).filter(([, q]) => q > 0).map(([id, q]) => `t[${id}]=${q}`).join('&');
    },
  }));

  // Salin teks ke clipboard
  Alpine.magic('copy', () => (text, label = 'Disalin ke clipboard') => {
    navigator.clipboard?.writeText(text);
    window.toast(label);
  });
});

// Spotlight hover pada kartu
document.addEventListener('pointermove', (e) => {
  const el = e.target.closest?.('.spotlight');
  if (!el) return;
  const r = el.getBoundingClientRect();
  el.style.setProperty('--mx', `${e.clientX - r.left}px`);
  el.style.setProperty('--my', `${e.clientY - r.top}px`);
});

// Render QR Code ke elemen [data-qr]
window.renderQR = () => {
  if (typeof qrcode === 'undefined') return;
  document.querySelectorAll('[data-qr]').forEach((el) => {
    const qr = qrcode(0, 'M');
    qr.addData(el.dataset.qr);
    qr.make();
    el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    el.querySelector('svg')?.setAttribute('class', 'h-full w-full');
  });
};
document.addEventListener('DOMContentLoaded', () => window.renderQR());

// Form GET: buang field kosong supaya URL filter tetap rapi (mis. ?gratis=1 saja)
document.addEventListener('submit', (e) => {
  const f = e.target;
  if (!(f instanceof HTMLFormElement) || (f.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
  f.querySelectorAll('input[name], select[name]').forEach((el) => {
    if (el.value === '' && !el.disabled) {
      el.dataset.wasEnabled = '1';
      el.disabled = true;
    }
  });
  // pulihkan bila navigasi dibatalkan (mis. bfcache)
  setTimeout(() => f.querySelectorAll('[data-was-enabled]').forEach((el) => { el.disabled = false; delete el.dataset.wasEnabled; }), 0);
});
