<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?= view('customer/_nav', ['active' => 'customer.profile']) ?>

<div class="container-page grid max-w-5xl gap-6 py-8 lg:grid-cols-[1fr_320px]">
    <div class="space-y-6">
        <form class="card" method="post" action="<?= url_to('customer.profile.update') ?>">
            <?= csrf_field() ?>
            <div class="card-header"><div><h2 class="card-title">Data akun</h2><p class="text-sm text-stone-500">Dipakai untuk mengisi data pemesan secara otomatis.</p></div></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label" for="p-name">Nama lengkap</label><input id="p-name" name="name" class="input" value="<?= esc(old('name', $user['name'])) ?>" required minlength="3" autocomplete="name"></div>
                <div><label class="label" for="p-email">Email</label><input id="p-email" type="email" class="input" value="<?= esc($user['email']) ?>" disabled><p class="hint">Email tidak dapat diubah.</p></div>
                <div><label class="label" for="p-phone">Nomor HP</label><input id="p-phone" name="phone" class="input" value="<?= esc(old('phone', (string) $user['phone'])) ?>" autocomplete="tel"></div>
            </div>
            <div class="flex justify-end border-t border-stone-100 px-5 py-4"><button class="btn btn-primary">Simpan perubahan</button></div>
        </form>

        <form class="card" method="post" action="<?= url_to('customer.password.update') ?>" x-data="{ show: false, pw: '' }">
            <?= csrf_field() ?>
            <div class="card-header"><div><h2 class="card-title">Ubah password</h2><p class="text-sm text-stone-500">Minimal 8 karakter, kombinasi huruf dan angka.</p></div></div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label" for="pw-old">Password saat ini</label><input id="pw-old" name="current" :type="show ? 'text' : 'password'" class="input" autocomplete="current-password" required></div>
                <div>
                    <label class="label" for="pw-new">Password baru</label><input id="pw-new" name="password" x-model="pw" :type="show ? 'text' : 'password'" class="input" autocomplete="new-password" required minlength="8">
                    <div class="mt-2 flex gap-1" aria-hidden="true">
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <span class="h-1 flex-1 rounded-full transition" :class="Math.min(4, Math.floor(pw.length / 3)) >= <?= $i ?> ? (pw.length >= 12 ? 'bg-emerald-500' : 'bg-amber-400') : 'bg-stone-200'"></span>
                        <?php endfor ?>
                    </div>
                </div>
                <div><label class="label" for="pw-conf">Konfirmasi password baru</label><input id="pw-conf" name="confirm" :type="show ? 'text' : 'password'" class="input" autocomplete="new-password" required></div>
                <label class="flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" class="checkbox" x-model="show"> Tampilkan password</label>
            </div>
            <div class="flex justify-end border-t border-stone-100 px-5 py-4"><button class="btn btn-dark">Ubah password</button></div>
        </form>
    </div>

    <aside class="space-y-6">
        <div class="card card-body">
            <p class="text-sm font-semibold">Ringkasan</p>
            <dl class="mt-4 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-stone-50 p-3"><dt class="text-xs text-stone-500">Tiket aktif</dt><dd class="text-xl font-bold"><?= (int) ($stats['active'] ?? 0) ?></dd></div>
                <div class="rounded-xl bg-stone-50 p-3"><dt class="text-xs text-stone-500">Acara dihadiri</dt><dd class="text-xl font-bold"><?= (int) ($stats['attended'] ?? 0) ?></dd></div>
            </dl>
            <p class="mt-4 text-xs text-stone-500">Bergabung sejak <?= tgl($user['joined']) ?></p>
        </div>
    </aside>
</div>

<?= $this->endSection() ?>
