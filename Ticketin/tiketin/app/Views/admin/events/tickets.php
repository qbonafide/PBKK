<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php ob_start(); ?>
    <button class="btn btn-primary" @click="$dispatch('tier-form', { mode: 'new' })"><?= icon('plus') ?> Tambah Kategori Tiket</button>
<?php $actions = ob_get_clean(); ?>
<div x-data>
<?= view('admin/_header', ['title' => 'Kategori Tiket', 'subtitle' => esc($ev['name']) . ' · ' . tgl($ev['date'], 'long'), 'crumbs' => ['Acara' => url_to('admin.events'), $ev['name'] => url_to('admin.events.edit', $ev['id'])], 'actions' => $actions]) ?>

<div class="mb-6 flex gap-6 border-b border-stone-200 text-sm font-semibold">
    <a href="<?= url_to('admin.events.edit', $ev['id']) ?>" class="-mb-px border-b-2 border-transparent pb-3 text-stone-500 hover:text-stone-800">Informasi Acara</a>
    <a class="-mb-px border-b-2 border-brand-600 pb-3 text-stone-900" aria-current="page">Kategori Tiket <span class="ml-1 rounded-full bg-stone-100 px-1.5 text-xs"><?= count($ev['tiers']) ?></span></a>
</div>

<!-- Ringkasan stok -->
<?php $res = array_sum(array_column($ev['tiers'], 'reserved')); ?>
<div class="mb-6 grid gap-4 sm:grid-cols-4">
    <?php foreach ([['Total kuota', $ev['quota'], 'text-stone-900'], ['Terjual', $ev['sold'], 'text-emerald-600'], ['Direservasi', $res, 'text-amber-600'], ['Tersedia', $ev['available'], 'text-brand-600']] as [$l, $v, $c]): ?>
        <div class="card p-4"><p class="text-sm text-stone-500"><?= $l ?></p><p class="mt-1 text-2xl font-bold tabular-nums <?= $c ?>"><?= number_format($v, 0, ',', '.') ?></p></div>
    <?php endforeach ?>
</div>
<p class="-mt-3 mb-6 flex items-center gap-1.5 text-xs text-stone-500"><?= icon('info', 'size-3.5') ?> Tersedia = Kuota − Direservasi − Terjual. Reservasi dilepas otomatis jika pembayaran kedaluwarsa (15 menit).</p>

<div class="grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
    <?php foreach ($ev['tiers'] as $t):
        $avail = $t['quota'] - $t['sold'] - $t['reserved'];
        $sp = $t['quota'] ? $t['sold'] / $t['quota'] * 100 : 0;
        $rp = $t['quota'] ? $t['reserved'] / $t['quota'] * 100 : 0;
        $open = \App\Libraries\Present::tierOpen($t); ?>
        <div class="card flex flex-col">
            <div class="flex items-start justify-between gap-3 p-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2"><h3 class="font-semibold"><?= esc($t['name']) ?></h3><?= $avail <= 0 ? status_badge('soldout') : '' ?><?= $t['status'] === 'active' && ! $open ? '<span class="badge badge-gray">Di luar periode jual</span>' : '' ?></div>
                    <p class="mt-0.5 text-xl font-bold"><?= rupiah($t['price']) ?></p>
                </div>
                <form method="post" action="<?= url_to('admin.tickets.toggle', $t['id']) ?>">
                    <?= csrf_field() ?>
                    <button role="switch" aria-checked="<?= $t['status'] === 'active' ? 'true' : 'false' ?>" title="<?= $t['status'] === 'active' ? 'Hentikan penjualan' : 'Aktifkan penjualan' ?>"
                            class="relative h-6 w-11 shrink-0 rounded-full transition <?= $t['status'] === 'active' ? 'bg-brand-600' : 'bg-stone-300' ?>" aria-label="Status aktif <?= esc($t['name']) ?>">
                        <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition <?= $t['status'] === 'active' ? 'translate-x-5' : '' ?>"></span>
                    </button>
                </form>
            </div>
            <div class="px-5">
                <div class="flex h-2.5 overflow-hidden rounded-full bg-stone-100" role="img" aria-label="Terjual <?= $t['sold'] ?>, direservasi <?= $t['reserved'] ?>, tersedia <?= $avail ?>">
                    <div class="h-full bg-emerald-500" style="width: <?= $sp ?>%"></div>
                    <div class="h-full border-l-2 border-white bg-amber-400" style="width: <?= $rp ?>%"></div>
                </div>
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-stone-600">
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-emerald-500"></span>Terjual <?= number_format($t['sold'], 0, ',', '.') ?></span>
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-400"></span>Reservasi <?= $t['reserved'] ?></span>
                    <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-stone-300"></span>Tersedia <?= number_format(max(0, $avail), 0, ',', '.') ?></span>
                </div>
            </div>
            <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-stone-100 p-5 text-sm">
                <div><dt class="text-xs text-stone-500">Kuota</dt><dd class="font-semibold"><?= number_format($t['quota'], 0, ',', '.') ?></dd></div>
                <div><dt class="text-xs text-stone-500">Maks/pesanan</dt><dd class="font-semibold"><?= $t['max'] ?></dd></div>
                <div><dt class="text-xs text-stone-500">Periode jual</dt><dd class="font-semibold"><?= $t['sale_start'] ? tgl($t['sale_start'], 'dm') : '—' ?> – <?= $t['sale_end'] ? tgl($t['sale_end'], 'dm') : '—' ?></dd></div>
            </dl>
            <div class="mt-auto flex gap-2 border-t border-stone-100 p-3">
                <button class="btn btn-ghost btn-sm flex-1" @click="$dispatch('tier-form', { mode: 'edit', tier: <?= esc(json_encode($t), 'attr') ?> })"><?= icon('pencil') ?> Edit</button>
                <button class="btn btn-ghost btn-sm flex-1 text-rose-600 hover:bg-rose-50" @click="$dispatch('confirm', { title: 'Hapus kategori tiket?', body: 'Kategori yang sudah memiliki transaksi tidak bisa dihapus, hanya dinonaktifkan.', action: 'Hapus', url: '<?= url_to('admin.tickets.delete', $t['id']) ?>', danger: true })"><?= icon('trash-2') ?> Hapus</button>
            </div>
        </div>
    <?php endforeach ?>
</div>
</div>

<!-- Slide-over form -->
<div x-data="{ o: false, mode: 'new', t: {} }" @tier-form.window="mode = $event.detail.mode; t = $event.detail.tier || { id: '', name: '', desc: '', price: '', quota: '', max: <?= (int) setting('max_per_order') ?>, sale_start: '<?= date('Y-m-d') ?>', sale_end: '<?= $ev['date'] ?>' }; o = true" @keydown.escape.window="o = false">
    <div x-cloak x-show="o" class="fixed inset-0 z-[70]" role="dialog" aria-modal="true">
        <div x-show="o" x-transition.opacity class="absolute inset-0 bg-stone-950/40" @click="o = false"></div>
        <form x-show="o" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-x-full"
              class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl" method="post" action="<?= url_to('admin.tickets.save', $ev['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" :value="t.id">
            <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                <h2 class="text-lg font-semibold" x-text="mode === 'new' ? 'Tambah kategori tiket' : 'Edit kategori tiket'"></h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" @click="o = false" aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="flex-1 space-y-4 overflow-y-auto p-6">
                <div><label class="label" for="t-name">Nama kategori</label><input id="t-name" name="ticket_name" class="input" x-model="t.name" placeholder="Early Bird, Regular, VIP…" required></div>
                <div><label class="label" for="t-desc">Deskripsi singkat</label><textarea id="t-desc" name="description" rows="2" class="input" x-model="t.desc" placeholder="Benefit yang didapat"></textarea></div>
                <div class="grid grid-cols-2 gap-4">
                    <div><label class="label" for="t-price">Harga (Rp)</label><input id="t-price" name="price" type="number" min="0" step="1000" class="input" x-model="t.price" required><p class="hint">Isi 0 untuk tiket gratis.</p></div>
                    <div><label class="label" for="t-quota">Kuota</label><input id="t-quota" name="quota" type="number" min="1" class="input" x-model="t.quota" required><p class="hint" x-show="t.id">Tidak boleh lebih kecil dari tiket terjual + direservasi.</p></div>
                    <div><label class="label" for="t-max">Maks. per pesanan</label><input id="t-max" name="max_per_order" type="number" min="1" max="20" class="input" x-model="t.max" required></div>
                    <div><label class="label" for="t-start">Mulai dijual</label><input id="t-start" name="sale_start" type="date" class="input" x-model="t.sale_start"></div>
                    <div class="col-span-2"><label class="label" for="t-end">Penjualan berakhir</label><input id="t-end" name="sale_end" type="date" class="input" x-model="t.sale_end" max="<?= $ev['date'] ?>"></div>
                </div>
            </div>
            <div class="flex gap-2 border-t border-stone-100 p-4">
                <button type="button" class="btn btn-outline flex-1" @click="o = false">Batal</button>
                <button class="btn btn-primary flex-1">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
