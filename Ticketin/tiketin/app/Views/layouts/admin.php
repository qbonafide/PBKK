<?php
$role  = auth_role();
$roles = \App\Libraries\Present::ROLES;
$me    = [auth_user()['name'], auth_user()['email']];
$path  = trim(uri_string(), '/');
$pendingPayments = (static function () use ($role) {
    $b = db_connect()->table('payments p')->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')->where('p.payment_status', 'pending');
    if ($role === 'organizer') {
        $b->where('e.organizer_id', auth_id());
    }

    return $role === 'officer' ? 0 : $b->countAllResults();
})();

// [route, ikon, label, role yang boleh] — mengikuti matriks hak akses PRD bagian 3
$menu = [
    'Utama' => [
        ['admin.dashboard', 'layout-dashboard', 'Dashboard', ['admin', 'organizer', 'officer']],
    ],
    'Acara' => [
        ['admin.events', 'calendar-days', $role === 'organizer' ? 'Acara Saya' : 'Acara', ['admin', 'organizer']],
        ['admin.categories', 'tags', 'Kategori Acara', ['admin']],
    ],
    'Transaksi' => [
        ['admin.bookings', 'shopping-bag', 'Pemesanan', ['admin', 'organizer']],
        ['admin.payments', 'credit-card', 'Pembayaran', ['admin', 'organizer']],
        ['admin.etickets', 'ticket', 'E-Ticket & Peserta', ['admin', 'organizer']],
    ],
    'Operasional' => [
        ['admin.checkin', 'scan-line', 'Check-in QR', ['admin', 'organizer', 'officer']],
        ['admin.reports', 'chart-column', 'Laporan', ['admin', 'organizer']],
    ],
    'Sistem' => [
        ['admin.users', 'users', 'Pengguna', ['admin']],
        ['admin.settings', 'settings', 'Pengaturan', ['admin']],
    ],
];
?>
<!doctype html>
<html lang="id">
<head>
    <?= $this->include('partials/head') ?>
    <?= $this->renderSection('head') ?>
</head>
<body class="bg-white" x-data="{ nav: false }">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-lift">Lewati ke konten</a>

<!-- Sidebar -->
<div x-cloak x-show="nav" x-transition.opacity class="fixed inset-0 z-40 bg-stone-950/40 lg:hidden" @click="nav = false"></div>
<aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform duration-200 lg:translate-x-0"
       :class="nav && 'translate-x-0'" aria-label="Navigasi dashboard">
    <div class="flex h-16 items-center justify-between px-5">
        <?= $this->include('partials/logo') ?>
        <button class="btn btn-ghost btn-icon btn-sm lg:hidden" @click="nav = false" aria-label="Tutup menu"><?= icon('x') ?></button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
        <?php foreach ($menu as $group => $items):
            $items = array_filter($items, static fn ($m) => in_array($role, $m[3], true));
            if (! $items) continue; ?>
            <div>
                <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-stone-400"><?= $group ?></p>
                <div class="mt-2 space-y-0.5">
                    <?php foreach ($items as [$route, $ic, $label]):
                        $href = url_to($route);
                        $on   = trim(parse_url($href, PHP_URL_PATH), '/') === $path || (str_starts_with($path, trim(parse_url($href, PHP_URL_PATH), '/') . '/') && $route !== 'admin.dashboard'); ?>
                        <a href="<?= $href ?>" class="side-link <?= $on ? 'active' : '' ?>" <?= $on ? 'aria-current="page"' : '' ?>>
                            <?= icon($ic) ?> <?= $label ?>
                            <?php if ($route === 'admin.payments' && $pendingPayments): ?><span class="ml-auto rounded-full bg-amber-100 px-1.5 text-[10px] font-semibold text-amber-700" title="Menunggu pembayaran"><?= $pendingPayments ?></span><?php endif ?>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endforeach ?>
    </nav>

    <div class="border-t border-stone-100 p-3">
        <a href="<?= url_to('home') ?>" class="side-link"><?= icon('external-link') ?> Lihat situs</a>
    </div>
</aside>

<div class="lg:pl-64">
    <!-- Topbar -->
    <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/85 px-4 backdrop-blur-lg sm:px-6">
        <button class="btn btn-ghost btn-icon lg:hidden" @click="nav = true" aria-label="Buka menu"><?= icon('panel-left') ?></button>

        <?php if ($role !== 'officer'): ?>
        <form action="<?= url_to('admin.bookings') ?>" method="get" class="input-icon hidden max-w-sm flex-1 md:block" role="search" x-data @keydown.window.ctrl.k.prevent="$refs.q.focus()">
            <label class="sr-only" for="global-q">Cari booking</label>
            <?= icon('search') ?>
            <input id="global-q" x-ref="q" type="search" name="q" class="input bg-stone-50" placeholder="Cari kode booking atau nama pemesan…">
            <kbd class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 rounded border border-stone-200 bg-white px-1.5 text-[10px] font-medium text-stone-400">Ctrl K</kbd>
        </form>
        <?php endif ?>

        <div class="ml-auto flex items-center gap-1.5">
            <div x-data="{ o: false }" class="relative" @keydown.escape="o = false">
                <button @click="o = !o" class="flex items-center gap-2 rounded-full p-0.5 transition hover:bg-stone-100 sm:pr-2" aria-haspopup="menu">
                    <?= avatar($me[0], 'size-8 text-xs') ?>
                    <span class="hidden text-left sm:block"><span class="block max-w-36 truncate text-sm font-semibold leading-tight"><?= esc($me[0]) ?></span><span class="block text-[11px] text-stone-500"><?= $roles[$role]['label'] ?></span></span>
                </button>
                <div x-cloak x-show="o" @click.outside="o = false" x-transition.origin.top.right class="absolute right-0 mt-2 w-56 rounded-xl border border-stone-200 bg-white p-1.5 shadow-lift" role="menu">
                    <div class="px-3 py-2"><p class="truncate text-sm font-semibold"><?= esc($me[0]) ?></p><p class="truncate text-xs text-stone-500"><?= esc($me[1]) ?></p></div>
                    <div class="my-1 h-px bg-stone-100"></div>
                    <?php if ($role === 'admin'): ?><a href="<?= url_to('admin.settings') ?>" class="side-link"><?= icon('settings') ?> Pengaturan</a><?php endif ?>
                    <form method="post" action="<?= url_to('logout') ?>"><?= csrf_field() ?><button class="side-link w-full text-rose-600 hover:bg-rose-50 hover:text-rose-700"><?= icon('log-out', '!text-rose-500') ?> Keluar</button></form>
                </div>
            </div>
        </div>
    </header>

    <main id="main" class="p-4 sm:p-6 lg:p-8">
        <?= $this->renderSection('content') ?>
    </main>
</div>

<?= $this->include('admin/_confirm') ?>
<?= $this->include('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
