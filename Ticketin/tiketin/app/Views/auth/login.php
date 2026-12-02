<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<h1 class="text-2xl font-bold tracking-tight">Selamat datang kembali</h1>
<p class="mt-1.5 text-sm text-stone-500">Masuk untuk melihat tiket dan melanjutkan pemesanan.</p>

<?php if (session('error')): ?>
    <div class="mt-6 flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert"><?= icon('circle-alert', 'size-4 mt-0.5 shrink-0') ?> <?= esc(session('error')) ?></div>
<?php endif ?>

<form method="post" action="<?= url_to('login.attempt') ?>" class="mt-8 space-y-4" x-data="{ show: false, loading: false }" @submit="loading = true" @demo-fill.window="$refs.email.value = $event.detail; $refs.pw.value = 'password123'; $el.requestSubmit()">
    <?= csrf_field() ?>
    <div>
        <label class="label" for="email">Email</label>
        <div class="input-icon"><?= icon('mail') ?><input id="email" x-ref="email" type="email" name="email" value="<?= esc(old('email') ?? '') ?>" class="input h-11" placeholder="nama@email.com" required autocomplete="email" autofocus></div>
    </div>
    <div>
        <div class="flex items-center justify-between">
            <label class="label" for="password">Password</label>
            <a href="<?= url_to('forgot') ?>" class="mb-1.5 text-xs font-medium text-brand-600 hover:underline">Lupa password?</a>
        </div>
        <div class="relative">
            <div class="input-icon"><?= icon('lock') ?><input id="password" x-ref="pw" :type="show ? 'text' : 'password'" name="password" class="input h-11 pr-10" placeholder="Masukkan password" required autocomplete="current-password"></div>
            <button type="button" @click="show = !show" class="absolute right-1 top-1/2 flex size-9 -translate-y-1/2 items-center justify-center rounded-md text-stone-400 hover:text-stone-700" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                <span x-show="!show"><?= icon('eye', 'size-4') ?></span><span x-show="show" x-cloak><?= icon('eye-off', 'size-4') ?></span>
            </button>
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" name="remember" class="checkbox"> Ingat saya</label>
    <button class="btn btn-primary btn-lg w-full" :disabled="loading">
        <span x-text="loading ? 'Memproses…' : 'Masuk'">Masuk</span>
    </button>
</form>

<?php if (ENVIRONMENT === 'development'): ?>
<div class="mt-8 rounded-xl border border-dashed border-stone-300 bg-stone-50 p-4" x-data data-dev-only>
    <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-stone-500"><?= icon('flask-conical', 'size-3.5') ?> Akun uji (development) · masuk sebagai</p>
    <div class="mt-3 grid grid-cols-2 gap-2">
        <?php foreach (['nadia.putri@mail.com' => ['user-round', 'Customer'], 'admin@tiketin.id' => ['shield', 'Super Admin'], 'halo@senjakreatif.id' => ['calendar-cog', 'Organizer'], 'bagas.officer@tiketin.id' => ['scan-line', 'Ticket Officer']] as $mail => [$ic, $l]): ?>
            <button type="button" @click="$dispatch('demo-fill', '<?= $mail ?>')" class="btn btn-outline btn-sm w-full justify-start"><?= icon($ic) ?> <?= $l ?></button>
        <?php endforeach ?>
    </div>
    <p class="mt-2 text-[11px] text-stone-400">Dari data seeder. Panel ini tidak tampil di production.</p>
</div>
<?php endif ?>

<p class="mt-8 text-center text-sm text-stone-500">Belum punya akun? <a href="<?= url_to('register') ?>" class="font-semibold text-brand-600 hover:underline">Daftar gratis</a></p>

<?= $this->endSection() ?>
