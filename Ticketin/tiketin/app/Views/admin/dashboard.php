<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php $role = auth_role(); ?>

<?php if ($role === 'officer'): ?>
<!-- ======================= OFFICER ======================= -->
<?= view('admin/_header', ['title' => 'Halo, ' . esc(strtok(auth_user()['name'], ' ')) . ' 👋', 'subtitle' => 'Pilih acara yang ditugaskan kepadamu, lalu mulai memindai tiket peserta.']) ?>
<?php if (! $assigned): ?>
    <div class="card flex flex-col items-center px-6 py-16 text-center"><span class="flex size-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-500"><?= icon('calendar-x', 'size-6') ?></span><p class="mt-4 font-semibold">Belum ada acara yang ditugaskan</p><p class="mt-1 text-sm text-stone-500">Hubungi admin untuk penugasan acara.</p></div>
<?php endif ?>
<div class="grid gap-4 md:grid-cols-2">
    <?php foreach ($assigned as $i => $ev): $today = $ev['date'] === date('Y-m-d'); $pct = $ev['sold'] ? round($ev['checked_in'] / $ev['sold'] * 100) : 0; ?>
        <div class="card overflow-hidden">
            <div class="relative h-32">
                <img src="<?= unsplash($ev['image'], 700, 260) ?>" alt="" class="size-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></div>
                <span class="badge absolute left-4 top-4 <?= $today ? 'bg-emerald-500 text-white ring-0' : 'bg-white/90 text-stone-800 ring-0' ?>"><?= $today ? 'Berlangsung hari ini' : tgl($ev['date']) ?></span>
                <p class="absolute bottom-3 left-4 right-4 font-semibold text-white"><?= esc($ev['name']) ?></p>
            </div>
            <div class="card-body">
                <div class="flex items-center justify-between text-sm"><span class="text-stone-500">Check-in</span><span class="font-semibold tabular-nums"><?= number_format($ev['checked_in'], 0, ',', '.') ?> / <?= number_format($ev['sold'], 0, ',', '.') ?></span></div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full bg-emerald-500" style="width: <?= $pct ?>%"></div></div>
                <a href="<?= url_to('admin.checkin') ?>?event=<?= $ev['id'] ?>" class="btn <?= $today ? 'btn-primary' : 'btn-outline' ?> mt-4 w-full"><?= icon('scan-line') ?> <?= $today ? 'Mulai scan' : 'Buka pemindai' ?></a>
            </div>
        </div>
    <?php endforeach ?>
</div>
<div class="card mt-6">
    <div class="card-header"><h2 class="card-title">Riwayat check-in terakhir</h2><a href="<?= url_to('admin.checkin') ?>" class="text-sm font-medium text-brand-600 hover:underline">Lihat semua</a></div>
    <?= view('admin/_checkin_list', ['checkins' => $checkins]) ?>
</div>

<?php else: ?>
<!-- ======================= ADMIN / ORGANIZER ======================= -->
<?php
$isOrg = $role === 'organizer';
ob_start(); ?>
    <a href="<?= url_to('admin.reports') ?>" class="btn btn-outline"><?= icon('file-bar-chart') ?> Laporan</a>
    <a href="<?= url_to('admin.events.new') ?>" class="btn btn-primary"><?= icon('plus') ?> Buat Acara</a>
<?php $actions = ob_get_clean(); ?>
<?= view('admin/_header', ['title' => $isOrg ? 'Dashboard Penyelenggara' : 'Dashboard', 'subtitle' => $isOrg ? 'Ringkasan acara yang dikelola Senja Kreatif Production.' : 'Ringkasan performa penjualan tiket di seluruh platform.', 'actions' => $actions]) ?>

<!-- KPI -->
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ($kpis as $k): ?>
        <div class="card spotlight p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-stone-500"><?= $k['label'] ?></p>
                <span class="flex size-9 items-center justify-center rounded-lg bg-stone-100 text-stone-600"><?= icon($k['icon'], 'size-4') ?></span>
            </div>
            <p class="mt-3 text-2xl font-bold tracking-tight tabular-nums"><?= $k['value'] ?></p>
            <p class="mt-1 flex items-center gap-1 text-xs">
                <?php if ($k['delta'] !== null): ?>
                    <span class="inline-flex items-center gap-0.5 font-semibold <?= $k['delta'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= icon($k['delta'] >= 0 ? 'trending-up' : 'trending-down', 'size-3.5') ?><?= $k['delta'] >= 0 ? '+' : '' ?><?= $k['delta'] ?>%</span>
                <?php endif ?>
                <span class="text-stone-500"><?= $k['note'] ?></span>
            </p>
        </div>
    <?php endforeach ?>
</div>

<!-- Grafik -->
<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <div class="card xl:col-span-2">
        <div class="card-header">
            <div><h2 class="card-title">Pendapatan harian</h2><p class="text-sm text-stone-500">30 hari terakhir · total <span class="font-semibold text-stone-900"><?= rupiah_short(array_sum($chart['revenue'])) ?></span></p></div>
            <div class="inline-flex rounded-lg bg-stone-100 p-0.5 text-xs font-semibold" x-data="{ m: 'rev' }">
                <button class="rounded-md px-2.5 py-1" :class="m==='rev' ? 'bg-white shadow-sm' : 'text-stone-500'" @click="m='rev'; window.setMetric('rev')">Pendapatan</button>
                <button class="rounded-md px-2.5 py-1" :class="m==='qty' ? 'bg-white shadow-sm' : 'text-stone-500'" @click="m='qty'; window.setMetric('qty')">Tiket</button>
            </div>
        </div>
        <div class="card-body"><div class="h-72"><canvas id="salesChart" role="img" aria-label="Grafik pendapatan harian 30 hari terakhir"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><div><h2 class="card-title">Tiket terjual per kategori</h2><p class="text-sm text-stone-500">Semua acara aktif</p></div></div>
        <div class="card-body space-y-4">
            <?php $max = max(array_column($byCategory, 'sold') ?: [1]); foreach ($byCategory as $c): ?>
                <div>
                    <div class="flex items-center justify-between text-sm"><span class="flex items-center gap-2 font-medium"><?= icon($c['icon'], 'size-4 text-stone-400') ?><?= esc($c['name']) ?></span><span class="tabular-nums text-stone-600"><?= number_format($c['sold'], 0, ',', '.') ?></span></div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full bg-sand-400" style="width: <?= round($c['sold'] / $max * 100) ?>%"></div></div>
                </div>
            <?php endforeach ?>
            <div class="rounded-xl bg-stone-50 p-4">
                <p class="text-xs text-stone-500">Rekap check-in acara hari ini</p>
                <div class="mt-1 flex items-end justify-between"><?php $tp = $today['total'] ? round($today['used'] / $today['total'] * 100) : 0; ?><p class="text-2xl font-bold"><?= number_format((int) $today['used'], 0, ',', '.') ?> <span class="text-sm font-medium text-stone-500">/ <?= number_format((int) $today['total'], 0, ',', '.') ?> peserta</span></p><span class="badge badge-green"><?= $tp ?>%</span></div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-stone-200"><div class="h-full rounded-full bg-emerald-500" style="width: <?= $tp ?>%"></div></div>
            </div>
        </div>
    </div>
</div>

<!-- Transaksi & acara populer -->
<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <div class="card overflow-hidden xl:col-span-2">
        <div class="card-header"><h2 class="card-title">Transaksi terbaru</h2><a href="<?= url_to('admin.bookings') ?>" class="text-sm font-medium text-brand-600 hover:underline">Lihat semua</a></div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Pemesan</th><th>Acara</th><th>Total</th><th>Status</th><th class="text-right">Waktu</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($bookings, 0, 6) as $b): ?>
                    <tr>
                        <td><div class="flex items-center gap-3"><?= avatar($b['user'], 'size-8 text-[11px]') ?><div><p class="whitespace-nowrap font-medium text-stone-900"><?= esc($b['user']) ?></p><p class="font-mono text-xs text-stone-500"><?= $b['code'] ?></p></div></div></td>
                        <td class="max-w-48 truncate"><?= esc($b['event']['name']) ?></td>
                        <td class="font-semibold tabular-nums text-stone-900"><?= rupiah($b['total']) ?></td>
                        <td><?= status_badge($b['status']) ?></td>
                        <td class="whitespace-nowrap text-right text-stone-500"><?= date('H:i', strtotime($b['created'])) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Acara terlaris</h2></div>
        <ul class="divide-y divide-stone-100">
            <?php foreach ($topEvents as $i => $ev): $pct = round(($ev['quota'] - $ev['available']) / $ev['quota'] * 100); ?>
                <li class="flex items-center gap-3 px-5 py-3.5">
                    <span class="w-4 text-sm font-bold text-stone-400"><?= $i + 1 ?></span>
                    <img src="<?= unsplash($ev['image'], 120, 120) ?>" alt="" class="size-10 rounded-lg object-cover">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold"><?= esc($ev['name']) ?></p>
                        <div class="mt-1 flex items-center gap-2"><div class="h-1.5 flex-1 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full bg-brand-500" style="width: <?= $pct ?>%"></div></div><span class="text-xs tabular-nums text-stone-500"><?= $pct ?>%</span></div>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    </div>
</div>
<?php endif ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (auth_role() !== 'officer'): ?>
<script src="<?= base_url('assets/vendor/chart.umd.min.js') ?>"></script>
<script>
(() => {
    const labels = <?= json_encode($chart['labels']) ?>;
    const data = { rev: <?= json_encode($chart['revenue']) ?>, qty: <?= json_encode($chart['qty']) ?> };
    const brand = '#bc4529';
    const ctx = document.getElementById('salesChart');
    const grad = ctx.getContext('2d').createLinearGradient(0, 0, 0, 280);
    grad.addColorStop(0, 'rgba(188,69,41,.14)'); grad.addColorStop(1, 'rgba(188,69,41,0)');
    const fmt = { rev: (v) => 'Rp' + v.toLocaleString('id-ID'), qty: (v) => v.toLocaleString('id-ID') + ' tiket' };
    let metric = 'rev';
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#78716c';
    const chart = new Chart(ctx, {
        type: 'line',
        data: { labels, datasets: [{ data: data.rev, borderColor: brand, backgroundColor: grad, fill: true, borderWidth: 2, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 5, pointHoverBackgroundColor: brand, pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2 }] },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1c1917', padding: 10, cornerRadius: 8, displayColors: false, callbacks: { label: (c) => fmt[metric](c.parsed.y) } } },
            scales: {
                x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 8 } },
                y: { beginAtZero: true, grid: { color: '#f5f5f4' }, border: { display: false }, ticks: { maxTicksLimit: 5, callback: (v) => metric === 'rev' ? (v >= 1e6 ? (v / 1e6) + ' jt' : v / 1e3 + ' rb') : v } },
            },
        },
    });
    window.setMetric = (m) => { metric = m; chart.data.datasets[0].data = data[m]; chart.update(); };
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
