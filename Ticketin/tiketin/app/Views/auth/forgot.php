<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<?php if (! session('sent')): ?>
    <span class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><?= icon('key-round', 'size-6') ?></span>
    <h1 class="mt-5 text-2xl font-bold tracking-tight">Lupa password?</h1>
    <p class="mt-1.5 text-sm text-stone-500">Masukkan email akunmu. Kami akan mengirim tautan untuk membuat password baru.</p>
    <?php if (session('error')): ?>
        <div class="mt-6 flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" role="alert"><?= icon('circle-alert', 'size-4 mt-0.5 shrink-0') ?> <?= esc(session('error')) ?></div>
    <?php endif ?>
    <form class="mt-8 space-y-4" method="post" action="<?= url_to('forgot.send') ?>">
        <?= csrf_field() ?>
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" type="email" name="email" class="input h-11" placeholder="nama@email.com" required autocomplete="email" autofocus>
        </div>
        <button class="btn btn-primary btn-lg w-full">Kirim tautan reset</button>
    </form>
<?php else: ?>
    <div class="text-center">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"><?= icon('mail-check', 'size-6') ?></span>
        <h1 class="mt-5 text-2xl font-bold tracking-tight">Cek email kamu</h1>
        <p class="mt-1.5 text-sm text-stone-500">Jika <span class="font-medium text-stone-900"><?= esc(session('sent')) ?></span> terdaftar, tautan reset password sudah dikirim. Tautan berlaku 60 menit.</p>
        <?php if (session('dev_link')): ?>
            <div class="mt-6 rounded-xl border border-dashed border-stone-300 bg-stone-50 p-4 text-left" data-dev-only>
                <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-stone-500"><?= icon('flask-conical', 'size-3.5') ?> Mode development</p>
                <p class="mt-1 text-xs text-stone-500">Layanan email belum dikonfigurasi, jadi tautannya ditampilkan di sini.</p>
                <a href="<?= esc(session('dev_link')) ?>" class="btn btn-soft btn-sm mt-3 w-full">Buka tautan reset</a>
            </div>
        <?php endif ?>
    </div>
<?php endif ?>
<a href="<?= url_to('login') ?>" class="mt-8 flex items-center justify-center gap-1.5 text-sm font-medium text-stone-500 hover:text-stone-900"><?= icon('arrow-left', 'size-4') ?> Kembali ke halaman masuk</a>

<?= $this->endSection() ?>
