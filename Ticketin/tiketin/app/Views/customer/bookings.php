<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?= view('customer/_nav', ['active' => 'customer.bookings']) ?>

<div class="container-page py-8">
    <div class="flex flex-wrap items-center gap-2">
        <?php foreach (['' => 'Semua', 'pending' => 'Menunggu', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan'] as $k => $l): ?>
            <a href="?status=<?= $k ?>" class="chip <?= $filter === $k ? 'active' : '' ?>"><?= $l ?></a>
        <?php endforeach ?>
    </div>

    <div class="mt-6 space-y-3">
        <?php foreach ($bookings as $b): $ev = $b['event']; ?>
            <a href="<?= url_to('customer.booking', $b['code']) ?>" class="card group flex flex-col gap-4 p-4 transition hover:border-stone-300 hover:shadow-lift sm:flex-row sm:items-center">
                <img src="<?= unsplash($ev['image'], 200, 200) ?>" alt="" class="hidden size-16 shrink-0 rounded-xl object-cover sm:block">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs text-stone-500"><?= $b['code'] ?></span>
                        <?= status_badge($b['status']) ?>
                    </div>
                    <p class="mt-1 truncate font-semibold group-hover:text-brand-700"><?= esc($ev['name']) ?></p>
                    <p class="text-xs text-stone-500"><?= implode(', ', array_map(static fn ($i) => $i['qty'] . '× ' . $i['tier'], $b['items'])) ?> · <?= esc($b['method']) ?></p>
                </div>
                <div class="flex items-center justify-between gap-6 sm:block sm:text-right">
                    <p class="text-xs text-stone-500"><?= tgl($b['created']) ?>, <?= date('H:i', strtotime($b['created'])) ?></p>
                    <p class="font-bold"><?= rupiah($b['total']) ?></p>
                </div>
                <?php if ($b['status'] === 'pending'): ?>
                    <span class="btn btn-primary btn-sm">Bayar</span>
                <?php else: ?>
                    <?= icon('chevron-right', 'hidden size-5 text-stone-400 sm:block') ?>
                <?php endif ?>
            </a>
        <?php endforeach ?>
        <?php if (! $bookings): ?>
            <div class="flex flex-col items-center rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-500"><?= icon('receipt-text', 'size-6') ?></span>
                <h2 class="mt-4 font-semibold">Tidak ada pesanan</h2>
                <p class="mt-1 text-sm text-stone-500">Tidak ada pesanan dengan status ini.</p>
            </div>
        <?php endif ?>
    </div>
</div>

<?= $this->endSection() ?>
