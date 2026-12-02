<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/_header', ['title' => 'Pengaturan', 'subtitle' => 'Profil aplikasi dan konfigurasi transaksi.']) ?>
<?php $toggle = static fn (string $name, bool $on) => '<span x-data="{ on: ' . ($on ? 'true' : 'false') . ' }" class="shrink-0"><input type="hidden" name="' . $name . '" :value="on ? 1 : 0"><button type="button" role="switch" :aria-checked="on" @click="on = !on" class="relative block h-6 w-11 rounded-full transition" :class="on ? \'bg-brand-600\' : \'bg-stone-300\'"><span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition" :class="on && \'translate-x-5\'"></span></button></span>'; ?>

<div class="grid gap-6 lg:grid-cols-[220px_1fr]" x-data="{ tab: 'umum' }">
    <nav class="flex gap-1 overflow-x-auto lg:flex-col" aria-label="Bagian pengaturan">
        <?php foreach (['umum' => ['building-2', 'Umum'], 'transaksi' => ['receipt-text', 'Transaksi'], 'pembayaran' => ['credit-card', 'Payment Gateway'], 'email' => ['mail', 'Email & Notifikasi']] as $k => [$ic, $l]): ?>
            <button type="button" @click="tab = '<?= $k ?>'" class="side-link shrink-0" :class="tab === '<?= $k ?>' && 'active'"><?= icon($ic) ?> <?= $l ?></button>
        <?php endforeach ?>
    </nav>

    <form class="card" method="post" action="<?= url_to('admin.settings.save') ?>">
        <?= csrf_field() ?>
        <div x-show="tab === 'umum'" class="card-body space-y-4">
            <h2 class="card-title">Profil aplikasi</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="s-name">Nama aplikasi</label><input id="s-name" name="app_name" class="input" value="<?= esc($s['app_name']) ?>" required></div>
                <div><label class="label" for="s-mail">Email bantuan</label><input id="s-mail" name="support_email" type="email" class="input" value="<?= esc($s['support_email']) ?>" required></div>
                <div><label class="label" for="s-phone">Telepon</label><input id="s-phone" name="support_phone" class="input" value="<?= esc($s['support_phone']) ?>"></div>
                <div><label class="label" for="s-tz">Zona waktu</label><input id="s-tz" class="input" value="<?= esc(config('App')->appTimezone) ?> (WIB)" disabled><p class="hint">Diatur di app/Config/App.php.</p></div>
            </div>
            <div class="flex items-center justify-between gap-4 rounded-xl border border-stone-200 p-4">
                <span><span class="block text-sm font-semibold">Wajib persetujuan admin</span><span class="text-xs text-stone-500">Acara baru dari organizer harus direview sebelum dipublikasikan.</span></span>
                <?= $toggle('require_approval', $s['require_approval'] === '1') ?>
            </div>
        </div>
        <div x-show="tab === 'transaksi'" x-cloak class="card-body space-y-4">
            <h2 class="card-title">Aturan transaksi</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="s-exp">Batas waktu pembayaran</label><div class="flex"><input id="s-exp" name="payment_expiry" type="number" min="1" max="1440" class="input rounded-r-none" value="<?= esc($s['payment_expiry']) ?>"><span class="flex items-center rounded-r-lg border border-l-0 border-stone-200 bg-stone-50 px-3 text-sm text-stone-500">menit</span></div></div>
                <div><label class="label" for="s-fee">Biaya layanan per pesanan</label><div class="flex"><span class="flex items-center rounded-l-lg border border-r-0 border-stone-200 bg-stone-50 px-3 text-sm text-stone-500">Rp</span><input id="s-fee" name="admin_fee" type="number" min="0" step="500" class="input rounded-l-none" value="<?= esc($s['admin_fee']) ?>"></div><p class="hint">Tidak dikenakan untuk tiket gratis.</p></div>
                <div><label class="label" for="s-max">Maks. tiket per pesanan (default kategori baru)</label><input id="s-max" name="max_per_order" type="number" min="1" max="20" class="input" value="<?= esc($s['max_per_order']) ?>"></div>
            </div>
        </div>
        <div x-show="tab === 'pembayaran'" x-cloak class="card-body space-y-4">
            <h2 class="card-title">Payment gateway</h2>
            <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"><?= icon('flask-conical', 'size-4 mt-0.5 shrink-0') ?> Mode sandbox simulasi aktif. Notifikasi pembayaran diverifikasi dengan HMAC-SHA256 menggunakan server key di file <code class="font-mono">.env</code>.</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label" for="s-key">Server key</label><input id="s-key" class="input font-mono" value="<?= esc(substr($key, 0, 6) . str_repeat('•', max(0, strlen($key) - 10)) . substr($key, -4)) ?>" disabled><p class="hint">Ubah lewat <code class="font-mono">payment.serverKey</code> di file .env. Tidak pernah dikirim ke browser.</p></div>
                <div class="sm:col-span-2"><label class="label" for="s-hook">URL callback (webhook)</label>
                    <div class="flex gap-2"><input id="s-hook" class="input font-mono" value="<?= base_url('webhooks/payment') ?>" readonly><button type="button" class="btn btn-outline" @click="$copy('<?= base_url('webhooks/payment') ?>')" aria-label="Salin URL"><?= icon('copy') ?></button></div>
                    <p class="hint">Header <code class="font-mono">X-Signature</code> = HMAC-SHA256(reference|status|amount).</p></div>
            </div>
        </div>
        <div x-show="tab === 'email'" x-cloak class="card-body space-y-3">
            <h2 class="card-title">Email &amp; notifikasi</h2>
            <p class="text-sm text-stone-500">Layanan email belum dikonfigurasi. Preferensi ini akan dipakai saat SMTP diaktifkan.</p>
            <?php foreach (['notify_eticket' => 'Kirim e-ticket ke email setelah pembayaran berhasil', 'notify_reminder' => 'Kirim pengingat sebelum batas pembayaran', 'notify_h1' => 'Kirim pengingat H-1 acara ke peserta', 'notify_lowstock' => 'Notifikasi ke organizer saat tiket hampir habis (≥ 90%)'] as $k => $l): ?>
                <div class="flex items-center justify-between gap-4 rounded-xl border border-stone-200 p-4">
                    <span class="text-sm"><?= $l ?></span>
                    <?= $toggle($k, $s[$k] === '1') ?>
                </div>
            <?php endforeach ?>
        </div>
        <div class="flex justify-end gap-2 border-t border-stone-100 px-5 py-4"><a href="<?= url_to('admin.settings') ?>" class="btn btn-outline">Batal</a><button class="btn btn-primary">Simpan pengaturan</button></div>
    </form>
</div>

<?= $this->endSection() ?>
