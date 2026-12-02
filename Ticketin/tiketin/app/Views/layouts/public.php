<?php
$demoUser = auth_user();
$path     = trim(uri_string(), '/');
?>
<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
    <?= $this->include('partials/head') ?>
</head>
<body class="flex min-h-screen flex-col">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-lift">Lewati ke konten</a>

<header x-data="{ open: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 8"
        class="sticky top-0 z-50 border-b transition-colors duration-200"
        :class="scrolled ? 'border-stone-200/80 bg-white/85 backdrop-blur-lg' : 'border-transparent bg-stone-50/0'">
    <nav class="container-page flex h-16 items-center gap-6">
        <?= $this->include('partials/logo') ?>

        <div class="hidden items-center gap-1 md:flex">
            <a href="<?= url_to('events.index') ?>" class="nav-link <?= str_starts_with($path, 'events') ? 'active' : '' ?>">Jelajahi Acara</a>
            <a href="<?= url_to('events.index') ?>?kategori=konser" class="nav-link">Konser</a>
            <a href="<?= url_to('events.index') ?>?kategori=seminar" class="nav-link">Seminar</a>
            <a href="<?= url_to('home') ?>#cara-pesan" class="nav-link">Cara Pesan</a>
        </div>

        <div class="ml-auto flex items-center gap-2">
            <a href="<?= url_to('events.index') ?>" class="btn btn-ghost btn-icon md:hidden" aria-label="Cari acara"><?= icon('search') ?></a>
            <?php if ($demoUser): ?>
                <a href="<?= url_to('customer.tickets') ?>" class="btn btn-ghost hidden sm:inline-flex"><?= icon('ticket') ?> Tiket Saya</a>
                <div x-data="{ m: false }" class="relative" @keydown.escape="m = false">
                    <button @click="m = !m" class="flex items-center gap-2 rounded-full p-0.5 pr-2 transition hover:bg-stone-100" :aria-expanded="m" aria-haspopup="menu">
                        <?= avatar($demoUser['name'], 'size-8 text-xs') ?>
                        <?= icon('chevron-down', 'size-4 text-stone-500') ?>
                    </button>
                    <div x-cloak x-show="m" @click.outside="m = false" x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-60 rounded-xl border border-stone-200 bg-white p-1.5 shadow-lift" role="menu">
                        <div class="px-3 py-2">
                            <p class="truncate text-sm font-semibold"><?= esc($demoUser['name']) ?></p>
                            <p class="truncate text-xs text-stone-500"><?= esc($demoUser['email']) ?></p>
                        </div>
                        <div class="my-1 h-px bg-stone-100"></div>
                        <?php if (($demoUser['role'] ?? 'customer') !== 'customer'): ?>
                            <a href="<?= url_to('admin.dashboard') ?>" class="side-link"><?= icon('layout-dashboard') ?> Dashboard Pengelola</a>
                        <?php endif ?>
                        <a href="<?= url_to('customer.tickets') ?>" class="side-link"><?= icon('ticket') ?> Tiket Saya</a>
                        <a href="<?= url_to('customer.bookings') ?>" class="side-link"><?= icon('receipt-text') ?> Riwayat Pesanan</a>
                        <a href="<?= url_to('customer.profile') ?>" class="side-link"><?= icon('user-round') ?> Profil</a>
                        <div class="my-1 h-px bg-stone-100"></div>
                        <form method="post" action="<?= url_to('logout') ?>"><?= csrf_field() ?>
                            <button class="side-link w-full text-rose-600 hover:bg-rose-50 hover:text-rose-700"><?= icon('log-out', '!text-rose-500') ?> Keluar</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= url_to('login') ?>" class="btn btn-ghost hidden sm:inline-flex">Masuk</a>
                <a href="<?= url_to('register') ?>" class="btn btn-dark">Daftar</a>
            <?php endif ?>
            <button @click="open = !open" class="btn btn-ghost btn-icon md:hidden" :aria-expanded="open" aria-label="Menu"><?= icon('menu') ?></button>
        </div>
    </nav>

    <div x-cloak x-show="open" x-transition class="border-t border-stone-200 bg-white md:hidden">
        <div class="container-page grid gap-1 py-3">
            <a href="<?= url_to('events.index') ?>" class="nav-link">Jelajahi Acara</a>
            <a href="<?= url_to('events.index') ?>?kategori=konser" class="nav-link">Konser</a>
            <a href="<?= url_to('events.index') ?>?kategori=seminar" class="nav-link">Seminar</a>
            <a href="<?= url_to('home') ?>#cara-pesan" class="nav-link">Cara Pesan</a>
            <?php if ($demoUser): ?>
                <a href="<?= url_to('customer.tickets') ?>" class="nav-link">Tiket Saya</a>
            <?php else: ?>
                <a href="<?= url_to('login') ?>" class="nav-link">Masuk</a>
            <?php endif ?>
        </div>
    </div>
</header>

<main id="main" class="flex-1">
    <?= $this->renderSection('content') ?>
</main>

<footer class="mt-24 border-t border-stone-200 bg-white">
    <div class="container-page flex flex-col gap-8 py-10 md:flex-row md:items-start md:justify-between">
        <?= $this->include('partials/logo') ?>
        <nav class="grid grid-cols-2 gap-x-12 gap-y-2.5 text-sm text-stone-500 sm:grid-cols-3" aria-label="Footer">
            <a class="hover:text-stone-900" href="<?= url_to('events.index') ?>">Semua Acara</a>
            <a class="hover:text-stone-900" href="<?= url_to('home') ?>#cara-pesan">Cara Memesan</a>
            <a class="hover:text-stone-900" href="<?= url_to('login') ?>">Masuk</a>
            <a class="hover:text-stone-900" href="<?= url_to('events.index') ?>?kategori=konser">Konser</a>
            <a class="hover:text-stone-900" href="<?= url_to('home') ?>#faq">FAQ</a>
            <a class="hover:text-stone-900" href="<?= url_to('register') ?>">Daftar</a>
        </nav>
    </div>
    <div class="container-page border-t border-stone-100 py-6 text-xs text-stone-400">&copy; <?= date('Y') ?> Tiketin</div>
</footer>

<?= $this->include('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
