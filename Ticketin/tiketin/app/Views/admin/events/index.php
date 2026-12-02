<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php ob_start(); ?>
    <a href="<?= url_to('admin.events.new') ?>" class="btn btn-primary"><?= icon('plus') ?> Buat Acara</a>
<?php $actions = ob_get_clean(); ?>
<div x-data>
<?= view('admin/_header', ['title' => $title, 'subtitle' => 'Kelola informasi acara, jadwal, lokasi, dan status publikasi.', 'actions' => $actions]) ?>

<div class="mb-4 flex gap-2 overflow-x-auto">
    <?php $all = array_sum($counts) - ($counts['archived'] ?? 0); ?>
    <?php foreach (['' => ['Semua', $all], 'published' => ['Dipublikasikan', $counts['published'] ?? 0], 'review' => ['Menunggu review', $counts['review'] ?? 0], 'draft' => ['Draf', $counts['draft'] ?? 0], 'archived' => ['Diarsipkan', $counts['archived'] ?? 0]] as $k => [$l, $n]): ?>
        <a href="<?= url_to('admin.events') . ($k ? '?status=' . $k : '') ?>" class="chip shrink-0 <?= $status === $k ? 'active' : '' ?>"><?= $l ?> <span class="text-xs opacity-60"><?= $n ?></span></a>
    <?php endforeach ?>
</div>

<div class="card overflow-hidden">
    <?= view('admin/_table_toolbar', [
        'placeholder' => 'Cari nama acara…',
        'q'           => service('request')->getGet('q'),
        'keep'        => ['status' => $status],
        'filters'     => ['category' => ['label' => 'Kategori', 'options' => array_column($categories, 'category_name', 'id'), 'value' => service('request')->getGet('category')]],
    ]) ?>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Acara</th><th>Jadwal</th><th>Terjual</th><th>Pendapatan</th><th>Status</th><th class="w-0"><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($events as $ev): $pct = $ev['quota'] ? round($ev['sold'] / $ev['quota'] * 100) : 0; ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <img src="<?= unsplash($ev['image'], 120, 120) ?>" alt="" class="size-11 shrink-0 rounded-lg object-cover">
                            <div class="min-w-0">
                                <a href="<?= url_to('admin.events.edit', $ev['id']) ?>" class="block max-w-64 truncate font-semibold text-stone-900 hover:text-brand-700"><?= esc($ev['name']) ?></a>
                                <p class="text-xs text-stone-500"><?= esc($ev['category_name']) ?> · <?= esc($ev['city']) ?><?= auth_role() === 'admin' ? ' · ' . esc($ev['organizer']) : '' ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="whitespace-nowrap"><p class="text-stone-900"><?= tgl($ev['date']) ?></p><p class="text-xs text-stone-500"><?= $ev['start'] ?><?= $ev['end'] ? '–' . $ev['end'] : '' ?></p></td>
                    <td class="min-w-36">
                        <?php if ($ev['quota']): ?>
                            <p class="text-xs tabular-nums"><span class="font-semibold text-stone-900"><?= number_format($ev['sold'], 0, ',', '.') ?></span> / <?= number_format($ev['quota'], 0, ',', '.') ?></p>
                            <div class="mt-1.5 h-1.5 w-28 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full <?= $pct >= 85 ? 'bg-brand-600' : 'bg-sand-400' ?>" style="width: <?= $pct ?>%"></div></div>
                        <?php else: ?>
                            <a href="<?= url_to('admin.events.tickets', $ev['id']) ?>" class="text-xs font-medium text-brand-600 hover:underline">+ Tambah tiket</a>
                        <?php endif ?>
                    </td>
                    <td class="font-semibold tabular-nums text-stone-900"><?= $ev['revenue'] ? rupiah_short($ev['revenue']) : '—' ?></td>
                    <td><?= status_badge($ev['status']) ?></td>
                    <td>
                        <div x-data="{ o: false }" class="relative" @keydown.escape="o = false">
                            <button @click="o = !o" class="btn btn-ghost btn-sm btn-icon" aria-label="Aksi untuk <?= esc($ev['name']) ?>"><?= icon('ellipsis') ?></button>
                            <div x-cloak x-show="o" @click.outside="o = false" x-transition.origin.top.right class="absolute right-0 z-20 mt-1 w-52 rounded-xl border border-stone-200 bg-white p-1.5 text-left shadow-lift">
                                <?php if ($ev['status'] === 'published'): ?><a href="<?= url_to('events.show', $ev['slug']) ?>" target="_blank" class="side-link"><?= icon('eye') ?> Lihat halaman</a><?php endif ?>
                                <a href="<?= url_to('admin.events.edit', $ev['id']) ?>" class="side-link"><?= icon('pencil') ?> Edit acara</a>
                                <a href="<?= url_to('admin.events.tickets', $ev['id']) ?>" class="side-link"><?= icon('ticket') ?> Kategori tiket</a>
                                <a href="<?= url_to('admin.etickets') ?>?event=<?= $ev['id'] ?>" class="side-link"><?= icon('users') ?> Daftar peserta</a>
                                <div class="my-1 h-px bg-stone-100"></div>
                                <?php if ($ev['status'] === 'archived'): ?>
                                    <button @click="o = false; $dispatch('confirm', { title: 'Pulihkan acara?', body: 'Acara akan dikembalikan sebagai draf.', action: 'Pulihkan', url: '<?= url_to('admin.events.archive', $ev['id']) ?>' })" class="side-link w-full"><?= icon('archive-restore') ?> Pulihkan</button>
                                <?php else: ?>
                                    <button @click="o = false; $dispatch('confirm', { title: 'Arsipkan acara?', body: 'Acara tidak akan tampil di halaman publik. Data transaksi tetap tersimpan.', action: 'Arsipkan', url: '<?= url_to('admin.events.archive', $ev['id']) ?>', danger: true })" class="side-link w-full text-rose-600 hover:bg-rose-50"><?= icon('archive', '!text-rose-500') ?> Arsipkan</button>
                                <?php endif ?>
                                <?php if (! $ev['sold']): ?>
                                    <button @click="o = false; $dispatch('confirm', { title: 'Hapus acara?', body: 'Acara yang belum memiliki transaksi akan dihapus.', action: 'Hapus', url: '<?= url_to('admin.events.delete', $ev['id']) ?>', danger: true })" class="side-link w-full text-rose-600 hover:bg-rose-50"><?= icon('trash-2', '!text-rose-500') ?> Hapus</button>
                                <?php endif ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $events): ?>
                <tr><td colspan="6" class="py-12 text-center text-stone-500">Belum ada acara. <a href="<?= url_to('admin.events.new') ?>" class="font-medium text-brand-600 hover:underline">Buat acara pertama</a>.</td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
    <?= view('admin/_pagination', ['page' => 1, 'pages' => 1, 'total' => count($events)]) ?>
</div>
</div>

<?= $this->endSection() ?>
