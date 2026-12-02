<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<h1 class="text-2xl font-bold tracking-tight">Buat akun Tiketin</h1>
<p class="mt-1.5 text-sm text-stone-500">Gratis. Simpan semua e-ticket kamu di satu tempat.</p>

<?php $errors = session('errors') ?? []; ?>
<?php if ($errors): ?>
    <div class="mt-6 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert">
        <ul class="list-disc space-y-0.5 pl-5"><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul>
    </div>
<?php endif ?>
<form method="post" action="<?= url_to('register.attempt') ?>" class="mt-8 space-y-4" x-data="{ show: false, pw: '' }">
    <?= csrf_field() ?>
    <div>
        <label class="label" for="name">Nama lengkap</label>
        <input id="name" name="name" value="<?= esc(old('name') ?? '') ?>" class="input h-11 <?= isset($errors['name']) ? 'border-rose-400' : '' ?>" placeholder="Sesuai kartu identitas" required autocomplete="name">
    </div>
    <div>
        <label class="label" for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= esc(old('email') ?? '') ?>" class="input h-11 <?= isset($errors['email']) ? 'border-rose-400' : '' ?>" placeholder="nama@email.com" required autocomplete="email">
    </div>
    <div>
        <label class="label" for="phone">Nomor HP <span class="font-normal text-stone-400">(opsional)</span></label>
        <input id="phone" type="tel" name="phone" value="<?= esc(old('phone') ?? '') ?>" class="input h-11" placeholder="08xx-xxxx-xxxx" autocomplete="tel">
    </div>
    <div>
        <label class="label" for="password">Password</label>
        <div class="relative">
            <input id="password" x-model="pw" :type="show ? 'text' : 'password'" name="password" class="input h-11 pr-10" placeholder="Minimal 8 karakter" required minlength="8" autocomplete="new-password">
            <button type="button" @click="show = !show" class="absolute right-1 top-1/2 flex size-9 -translate-y-1/2 items-center justify-center rounded-md text-stone-400 hover:text-stone-700" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                <span x-show="!show"><?= icon('eye', 'size-4') ?></span><span x-show="show" x-cloak><?= icon('eye-off', 'size-4') ?></span>
            </button>
        </div>
        <ul class="mt-2 space-y-1 text-xs">
            <li class="flex items-center gap-1.5 transition" :class="pw.length >= 8 ? 'text-emerald-600' : 'text-stone-400'"><span class="size-1.5 rounded-full bg-current"></span> Minimal 8 karakter</li>
            <li class="flex items-center gap-1.5 transition" :class="/\d/.test(pw) && /[a-zA-Z]/.test(pw) ? 'text-emerald-600' : 'text-stone-400'"><span class="size-1.5 rounded-full bg-current"></span> Kombinasi huruf dan angka</li>
        </ul>
    </div>
    <label class="flex items-start gap-2 text-sm text-stone-600"><input type="checkbox" name="terms" class="checkbox mt-0.5" required> <span>Saya setuju dengan <a href="#" class="font-medium text-brand-600 hover:underline">Syarat Layanan</a> dan <a href="#" class="font-medium text-brand-600 hover:underline">Kebijakan Privasi</a>.</span></label>
    <button class="btn btn-primary btn-lg w-full">Daftar</button>
</form>

<p class="mt-8 text-center text-sm text-stone-500">Sudah punya akun? <a href="<?= url_to('login') ?>" class="font-semibold text-brand-600 hover:underline">Masuk</a></p>

<?= $this->endSection() ?>
