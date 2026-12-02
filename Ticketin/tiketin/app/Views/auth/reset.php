<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<span class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><?= icon('lock-keyhole', 'size-6') ?></span>
<h1 class="mt-5 text-2xl font-bold tracking-tight">Buat password baru</h1>
<p class="mt-1.5 text-sm text-stone-500">Minimal 8 karakter, kombinasi huruf dan angka.</p>
<?php if (session('error')): ?>
    <div class="mt-6 flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert"><?= icon('circle-alert', 'size-4 mt-0.5 shrink-0') ?> <?= esc(session('error')) ?></div>
<?php endif ?>
<form class="mt-8 space-y-4" method="post" action="<?= url_to('reset.do', $token) ?>" x-data="{ show: false }">
    <?= csrf_field() ?>
    <div><label class="label" for="password">Password baru</label><input id="password" name="password" :type="show ? 'text' : 'password'" class="input h-11" required minlength="8" autocomplete="new-password"></div>
    <div><label class="label" for="password_confirm">Konfirmasi password</label><input id="password_confirm" name="password_confirm" :type="show ? 'text' : 'password'" class="input h-11" required autocomplete="new-password"></div>
    <label class="flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" class="checkbox" x-model="show"> Tampilkan password</label>
    <button class="btn btn-primary btn-lg w-full">Simpan password</button>
</form>

<?= $this->endSection() ?>
