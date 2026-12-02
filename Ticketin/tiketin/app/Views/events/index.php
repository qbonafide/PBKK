<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<?php
$filterForm = static function (array $categories, array $cities, array $f, bool $auto) {
    // Desktop: setiap perubahan filter langsung memuat ulang hasil. Mobile: diterapkan lewat tombol.
    $submit = $auto ? 'onchange="this.form.requestSubmit()"' : '';
    ob_start(); ?>
    <div class="space-y-6">
        <fieldset>
            <legend class="text-sm font-semibold">Kategori</legend>
            <div class="mt-3 space-y-2.5">
                <label class="flex items-center gap-2.5 text-sm text-stone-700">
                    <input type="radio" name="kategori" value="" class="checkbox" <?= $f['kategori'] === '' ? 'checked' : '' ?> <?= $submit ?>> Semua kategori
                </label>
                <?php foreach ($categories as $c): ?>
                    <label class="flex items-center gap-2.5 text-sm text-stone-700">
                        <input type="radio" name="kategori" value="<?= esc($c['slug']) ?>" class="checkbox" <?= $f['kategori'] === $c['slug'] ? 'checked' : '' ?> <?= $submit ?>>
                        <?= esc($c['name']) ?>
                    </label>
                <?php endforeach ?>
            </div>
        </fieldset>
        <div class="h-px bg-stone-200"></div>
        <div>
            <label for="f-kota-<?= (int) $auto ?>" class="text-sm font-semibold">Kota</label>
            <select id="f-kota-<?= (int) $auto ?>" name="kota" class="input mt-3" <?= $submit ?>>
                <option value="">Semua kota</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= esc($c) ?>" <?= $f['kota'] === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div>
            <label for="f-waktu-<?= (int) $auto ?>" class="text-sm font-semibold">Waktu</label>
            <select id="f-waktu-<?= (int) $auto ?>" name="waktu" class="input mt-3" <?= $submit ?>>
                <?php foreach (['' => 'Kapan saja', 'minggu' => 'Minggu ini', 'bulan' => 'Bulan ini', '3bulan' => '3 bulan ke depan'] as $k => $l): ?>
                    <option value="<?= $k ?>" <?= $f['waktu'] === $k ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div x-data="{ free: <?= $f['gratis'] ? 'true' : 'false' ?> }">
            <p class="text-sm font-semibold">Harga</p>
            <div class="mt-3 grid grid-cols-2 gap-2" :class="free && 'opacity-50'">
                <input type="number" min="0" step="1000" name="min" value="<?= $f['min'] ?? '' ?>" class="input" placeholder="Min" aria-label="Harga minimum" :disabled="free" <?= $submit ?>>
                <input type="number" min="0" step="1000" name="max" value="<?= $f['max'] ?? '' ?>" class="input" placeholder="Maks" aria-label="Harga maksimum" :disabled="free" <?= $submit ?>>
            </div>
            <label class="mt-3 flex items-center gap-2.5 text-sm text-stone-700">
                <input type="checkbox" name="gratis" value="1" class="checkbox" x-model="free" <?= $f['gratis'] ? 'checked' : '' ?> <?= $submit ?>> Hanya acara gratis
            </label>
        </div>
    </div>
    <?php return ob_get_clean();
};
$waktuLabel = ['minggu' => 'Minggu ini', 'bulan' => 'Bulan ini', '3bulan' => '3 bulan ke depan'];
$active = array_filter([
    'q'        => $f['q'],
    'kategori' => $f['kategori'],
    'kota'     => $f['kota'],
    'waktu'    => $f['waktu'],
    'gratis'   => $f['gratis'] ? '1' : '',
    'min'      => $f['gratis'] ? null : $f['min'],
    'max'      => $f['gratis'] ? null : $f['max'],
], static fn ($v) => $v !== '' && $v !== null);
$chipLabel = static fn ($k, $v) => match ($k) {
    'kategori' => $categoryNames[$v] ?? $v,
    'waktu'    => $waktuLabel[$v] ?? $v,
    'gratis'   => 'Gratis',
    'min'      => 'Mulai ' . rupiah((int) $v),
    'max'      => 'Maks ' . rupiah((int) $v),
    'q'        => '“' . $v . '”',
    default    => $v,
};
?>

<section class="border-b border-stone-200 bg-white">
    <div class="container-page py-8 sm:py-10">
        <nav class="flex items-center gap-1.5 text-sm text-stone-500" aria-label="Breadcrumb">
            <a href="<?= url_to('home') ?>" class="hover:text-stone-900">Beranda</a> <?= icon('chevron-right', 'size-3.5') ?> <span class="text-stone-900">Jelajahi Acara</span>
        </nav>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Jelajahi Acara</h1>
        <p class="mt-1 text-stone-500">Temukan konser, seminar, festival, dan kegiatan komunitas di kotamu.</p>

        <form action="<?= url_to('events.index') ?>" method="get" class="mt-6 flex gap-2" role="search">
            <?php foreach ($active as $k => $v): if ($k === 'q') continue; ?><input type="hidden" name="<?= $k ?>" value="<?= esc((string) $v) ?>"><?php endforeach ?>
            <input type="hidden" name="sort" value="<?= esc($f['sort']) ?>">
            <label class="input-icon flex-1">
                <span class="sr-only">Cari acara</span>
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= esc($f['q']) ?>" class="input h-11" placeholder="Cari nama acara, penyelenggara, atau lokasi…">
            </label>
            <button class="btn btn-primary h-11">Cari</button>
        </form>

        <div class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
            <a href="<?= url_to('events.index') ?>" class="chip shrink-0 <?= $f['kategori'] === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($categories as $c): ?>
                <a href="<?= url_to('events.index') ?>?kategori=<?= $c['slug'] ?>" class="chip shrink-0 <?= $f['kategori'] === $c['slug'] ? 'active' : '' ?>"><?= icon($c['icon']) ?> <?= esc($c['name']) ?></a>
            <?php endforeach ?>
        </div>
    </div>
</section>

<div class="container-page grid gap-8 py-8 lg:grid-cols-[240px_1fr]" x-data="{ drawer: false }">
    <!-- Sidebar filter (desktop) -->
    <aside class="hidden lg:block" aria-label="Filter">
        <form action="<?= url_to('events.index') ?>" method="get" class="sticky top-24 -mx-1 max-h-[calc(100vh-7rem)] overflow-y-auto px-1 pb-6">
            <input type="hidden" name="q" value="<?= esc($f['q']) ?>">
            <input type="hidden" name="sort" value="<?= esc($f['sort']) ?>">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Filter</h2>
                <?php if ($active): ?><a href="<?= url_to('events.index') ?>" class="text-sm font-medium text-brand-600 hover:underline">Reset</a><?php endif ?>
            </div>
            <div class="mt-5"><?= $filterForm($categories, $cities, $f, true) ?></div>
        </form>
    </aside>

    <!-- Drawer filter (mobile) -->
    <div x-cloak x-show="drawer" class="fixed inset-0 z-[60] lg:hidden" role="dialog" aria-modal="true" aria-label="Filter">
        <div x-show="drawer" x-transition.opacity class="absolute inset-0 bg-stone-950/40" @click="drawer = false"></div>
        <form x-show="drawer" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-y-full"
              action="<?= url_to('events.index') ?>" method="get" class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white p-6">
            <input type="hidden" name="q" value="<?= esc($f['q']) ?>">
            <input type="hidden" name="sort" value="<?= esc($f['sort']) ?>">
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-stone-200"></div>
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Filter</h2>
                <button type="button" @click="drawer = false" class="btn btn-ghost btn-icon" aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="mt-4"><?= $filterForm($categories, $cities, $f, false) ?></div>
            <button class="btn btn-primary btn-lg mt-6 w-full">Terapkan filter</button>
        </form>
    </div>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-stone-600"><span class="font-semibold text-stone-900"><?= count($events) ?> acara</span> ditemukan
                <?php if ($f['q']): ?> untuk “<?= esc($f['q']) ?>”<?php endif ?>
            </p>
            <div class="flex items-center gap-2">
                <button @click="drawer = true" class="btn btn-outline lg:hidden"><?= icon('sliders-horizontal') ?> Filter <?php if ($active): ?><span class="rounded-full bg-brand-600 px-1.5 text-[10px] text-white"><?= count($active) ?></span><?php endif ?></button>
                <form action="<?= url_to('events.index') ?>" method="get">
                    <?php foreach ($active as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= esc((string) $v) ?>"><?php endforeach ?>
                    <label class="sr-only" for="sort">Urutkan</label>
                    <select id="sort" name="sort" class="input w-48" onchange="this.form.submit()">
                        <option value="terdekat" <?= $f['sort'] === 'terdekat' ? 'selected' : '' ?>>Tanggal terdekat</option>
                        <option value="termurah" <?= $f['sort'] === 'termurah' ? 'selected' : '' ?>>Harga terendah</option>
                        <option value="termahal" <?= $f['sort'] === 'termahal' ? 'selected' : '' ?>>Harga tertinggi</option>
                        <option value="populer" <?= $f['sort'] === 'populer' ? 'selected' : '' ?>>Paling populer</option>
                    </select>
                </form>
            </div>
        </div>

        <?php if ($active): ?>
            <div class="mt-4 flex flex-wrap gap-2">
                <?php foreach ($active as $k => $v): ?>
                    <?php $q = $active; unset($q[$k]); ?>
                    <a href="<?= url_to('events.index') . ($q ? '?' . http_build_query($q) : '') ?>" class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-sm font-medium text-brand-700 hover:bg-brand-100">
                        <?= esc($chipLabel($k, $v)) ?> <?= icon('x', 'size-3.5') ?>
                    </a>
                <?php endforeach ?>
            </div>
        <?php endif ?>

        <?php if ($events): ?>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($events as $ev): ?>
                    <?= view('partials/event_card', ['ev' => $ev]) ?>
                <?php endforeach ?>
            </div>

        <?php else: ?>
            <div class="mt-6 flex flex-col items-center rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-500"><?= icon('search-x', 'size-6') ?></span>
                <h2 class="mt-4 font-semibold">Acara tidak ditemukan</h2>
                <p class="mt-1 max-w-sm text-sm text-stone-500">Coba kata kunci lain atau hapus beberapa filter untuk melihat lebih banyak acara.</p>
                <a href="<?= url_to('events.index') ?>" class="btn btn-outline mt-6">Reset pencarian</a>
            </div>
        <?php endif ?>
    </div>
</div>

<?= $this->endSection() ?>
