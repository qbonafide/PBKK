<?php helper('url'); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman tidak ditemukan · Tiketin</title>
    <link rel="icon" href="<?= base_url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="bg-white">
<main class="flex min-h-screen flex-col items-center justify-center px-6 text-center">
    <a href="<?= base_url('/') ?>" class="mb-10 flex items-center gap-2 text-lg font-extrabold tracking-tight">
        <img src="<?= base_url('assets/img/favicon.svg') ?>" alt="" class="size-8"><span>tiketin<span class="text-brand-500">.</span></span>
    </a>
    <p class="text-7xl font-extrabold tracking-tight text-brand-600">404</p>
    <h1 class="mt-4 text-2xl font-bold tracking-tight text-stone-900">Halaman tidak ditemukan</h1>
    <p class="mt-2 max-w-md text-stone-500">Halaman yang kamu cari tidak ada atau kamu tidak memiliki akses ke halaman ini.</p>
    <div class="mt-8 flex gap-3">
        <a href="javascript:history.back()" class="btn btn-outline">Kembali</a>
        <a href="<?= base_url('/') ?>" class="btn btn-primary">Ke beranda</a>
    </div>
</main>
</body>
</html>
