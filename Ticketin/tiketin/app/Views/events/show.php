<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$tiersJs = array_map(static fn ($t) => [
    'id' => $t['id'], 'name' => $t['name'], 'price' => $t['price'], 'max' => $t['max'],
    'available' => \App\Libraries\Present::tierOpen($t) ? max(0, $t['quota'] - $t['sold'] - $t['reserved']) : 0,
], $ev['tiers']);
?>

<!-- Banner -->
<section class="relative isolate overflow-hidden bg-stone-950">
    <img src="<?= unsplash($ev['image'], 1600) ?>" alt="" class="absolute inset-0 -z-10 size-full scale-110 object-cover opacity-40 blur-2xl">
    <div class="container-page grid gap-8 py-8 lg:grid-cols-[1.3fr_1fr] lg:items-center lg:py-12">
        <div class="overflow-hidden rounded-2xl shadow-2xl ring-1 ring-white/10">
            <img src="<?= unsplash($ev['image'], 1200, 675) ?>" alt="Poster <?= esc($ev['name']) ?>" class="aspect-video w-full object-cover">
        </div>
        <div class="text-white">
            <nav class="flex items-center gap-1.5 text-sm text-white/60" aria-label="Breadcrumb">
                <a href="<?= url_to('events.index') ?>" class="hover:text-white">Acara</a> <?= icon('chevron-right', 'size-3.5') ?>
                <a href="<?= url_to('events.index') ?>?kategori=<?= $ev['category'] ?>" class="hover:text-white"><?= esc($ev['category_name']) ?></a>
            </nav>
            <h1 class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl"><?= esc($ev['name']) ?></h1>
            <p class="mt-3 text-white/70"><?= esc($ev['tagline']) ?></p>
            <dl class="mt-6 space-y-3 text-sm">
                <div class="flex items-start gap-3">
                    <dt class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/10"><?= icon('calendar-days', 'size-4') ?><span class="sr-only">Tanggal</span></dt>
                    <dd><p class="font-semibold"><?= tgl($ev['date'], 'long') ?></p><p class="text-white/60"><?= $ev['start'] ?> – <?= $ev['end'] ?> WIB</p></dd>
                </div>
                <div class="flex items-start gap-3">
                    <dt class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/10"><?= icon('map-pin', 'size-4') ?><span class="sr-only">Lokasi</span></dt>
                    <dd><p class="font-semibold"><?= esc($ev['venue']) ?></p><p class="text-white/60"><?= esc($ev['address']) ?></p></dd>
                </div>
            </dl>
            <div class="mt-6 flex items-center gap-2">
                <button class="btn border border-white/15 text-white hover:bg-white/10" x-data @click="$copy(location.href, 'Tautan acara disalin')"><?= icon('share-2') ?> Bagikan</button>
                <button class="btn border border-white/15 text-white hover:bg-white/10" x-data="{ on: false }" @click="on = !on; toast(on ? 'Ditambahkan ke favorit' : 'Dihapus dari favorit', 'info')">
                    <span :class="on && 'text-rose-400 [&_svg]:fill-current'"><?= icon('heart') ?></span> Simpan
                </button>
            </div>
        </div>
    </div>
</section>

<div class="container-page grid gap-10 py-10 lg:grid-cols-[1fr_380px]" x-data="ticketPicker(<?= esc(json_encode($tiersJs), 'attr') ?>)">
    <!-- Konten -->
    <div x-data="{ tab: 'deskripsi' }" class="min-w-0">
        <div class="flex gap-6 border-b border-stone-200" role="tablist">
            <?php foreach (['deskripsi' => 'Deskripsi', 'tiket' => 'Tiket', 'lokasi' => 'Lokasi', 'syarat' => 'Syarat & Ketentuan'] as $k => $l): ?>
                <button role="tab" @click="tab = '<?= $k ?>'" :aria-selected="tab === '<?= $k ?>'"
                        class="-mb-px border-b-2 pb-3 text-sm font-semibold transition <?= $k === 'tiket' ? 'lg:hidden' : '' ?>"
                        :class="tab === '<?= $k ?>' ? 'border-brand-600 text-stone-900' : 'border-transparent text-stone-500 hover:text-stone-800'"><?= $l ?></button>
            <?php endforeach ?>
        </div>

        <div x-show="tab === 'deskripsi'" class="pt-6">
            <div class="max-w-none space-y-4 leading-relaxed text-stone-700">
                <?php foreach (explode("\n\n", $ev['description']) as $p): ?><p><?= esc($p) ?></p><?php endforeach ?>
            </div>
            <h2 class="mt-8 font-semibold">Yang perlu kamu ketahui</h2>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                <?php foreach ([['qr-code', 'E-ticket dengan QR Code', 'Tunjukkan dari HP atau cetak PDF.'], ['id-card', 'Bawa identitas', 'KTP/kartu pelajar untuk verifikasi.'], ['clock', 'Datang lebih awal', 'Gerbang dibuka 60 menit sebelum acara.'], ['ban', 'Tidak dapat dipindahtangankan', 'Nama peserta tercetak di tiket.']] as [$ic, $t, $d]): ?>
                    <li class="flex gap-3 rounded-xl border border-stone-200 bg-white p-4">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><?= icon($ic, 'size-4') ?></span>
                        <span><span class="block text-sm font-semibold"><?= $t ?></span><span class="text-sm text-stone-500"><?= $d ?></span></span>
                    </li>
                <?php endforeach ?>
            </ul>

            <div class="mt-8 flex items-center gap-4 rounded-2xl border border-stone-200 bg-white p-5">
                <?= avatar($ev['organizer'], 'size-12 text-sm') ?>
                <div class="flex-1">
                    <p class="text-xs text-stone-500">Diselenggarakan oleh</p>
                    <p class="font-semibold"><?= esc($ev['organizer']) ?> <?= icon('badge-check', 'inline size-4 text-brand-600') ?></p>
                </div>
                <button class="btn btn-outline btn-sm">Ikuti</button>
            </div>
        </div>

        <div x-show="tab === 'tiket'" x-cloak class="pt-6 lg:hidden">
            <p class="text-sm text-stone-500">Pilih tiket pada panel di bawah.</p>
        </div>

        <div x-show="tab === 'lokasi'" x-cloak class="pt-6">
            <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
                <iframe title="Peta lokasi" class="h-80 w-full grayscale-[30%]" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        src="https://www.google.com/maps?q=<?= urlencode($ev['venue'] . ', ' . $ev['city']) ?>&output=embed"></iframe>
                <div class="flex items-center justify-between gap-4 p-4">
                    <div><p class="font-semibold"><?= esc($ev['venue']) ?></p><p class="text-sm text-stone-500"><?= esc($ev['address']) ?></p></div>
                    <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($ev['venue'] . ', ' . $ev['city']) ?>" class="btn btn-outline btn-sm shrink-0"><?= icon('navigation') ?> Petunjuk arah</a>
                </div>
            </div>
        </div>

        <div x-show="tab === 'syarat'" x-cloak class="pt-6">
            <ol class="list-decimal space-y-2 pl-5 text-sm leading-relaxed text-stone-700">
                <li>Satu e-ticket berlaku untuk satu orang dan satu kali masuk.</li>
                <li>Pembayaran harus diselesaikan dalam 15 menit setelah pesanan dibuat.</li>
                <li>Tiket yang sudah dibeli tidak dapat dikembalikan, kecuali acara dibatalkan oleh penyelenggara.</li>
                <li>Penyelenggara berhak menolak masuk jika QR Code sudah digunakan atau tidak valid.</li>
                <li>Dilarang membawa senjata tajam, obat-obatan terlarang, dan minuman keras.</li>
            </ol>
        </div>
    </div>

    <!-- Panel tiket -->
    <aside id="tiket" class="scroll-mt-24 lg:sticky lg:top-24 lg:self-start lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto lg:rounded-xl">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Pilih Tiket</h2>
                <span class="text-xs text-stone-500">Harga sudah termasuk pajak</span>
            </div>
            <ul class="divide-y divide-stone-100">
                <?php foreach ($ev['tiers'] as $i => $t):
                    $avail  = max(0, $t['quota'] - $t['sold'] - $t['reserved']);
                    $closed = ! \App\Libraries\Present::tierOpen($t);
                    $notYet = $t['status'] === 'active' && $t['sale_start_at'] && $t['sale_start_at'] > date('Y-m-d H:i:s');
                    $pct    = stock_percent($t); ?>
                    <li class="p-5 <?= ($avail === 0 || $closed) ? 'bg-stone-50/70' : '' ?>">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold <?= ($avail === 0 || $closed) ? 'text-stone-400' : '' ?>"><?= esc($t['name']) ?></p>
                                <p class="mt-0.5 text-xs leading-relaxed text-stone-500"><?= esc($t['desc']) ?></p>
                            </div>
                            <p class="shrink-0 font-bold <?= ($avail === 0 || $closed) ? 'text-stone-400 line-through' : '' ?>"><?= rupiah($t['price']) ?></p>
                        </div>
                        <div class="mt-4 flex items-center justify-between gap-3">
                            <?php if ($avail === 0): ?>
                                <span class="badge badge-gray">Habis terjual</span>
                            <?php elseif ($closed): ?>
                                <span class="badge badge-gray"><?= $notYet ? 'Dibuka ' . tgl($t['sale_start']) : 'Penjualan ditutup' ?></span>
                            <?php else: ?>
                                <div class="min-w-0 flex-1">
                                    <div class="h-1.5 w-full max-w-32 overflow-hidden rounded-full bg-stone-100">
                                        <div class="h-full rounded-full <?= $pct >= 85 ? 'bg-brand-600' : 'bg-sand-400' ?>" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <p class="mt-1 text-xs <?= $pct >= 85 ? 'font-medium text-brand-700' : 'text-stone-500' ?>">
                                        <?= $pct >= 85 ? 'Sisa ' . number_format($avail, 0, ',', '.') . ' tiket!' : 'Tersedia ' . number_format($avail, 0, ',', '.') ?>
                                    </p>
                                </div>
                                <div class="flex items-center gap-1 rounded-lg border border-stone-200 p-0.5">
                                    <button type="button" @click="dec(tiers[<?= $i ?>])" :disabled="qty[<?= $t['id'] ?>] === 0" class="btn btn-ghost btn-sm btn-icon" aria-label="Kurangi <?= esc($t['name']) ?>"><?= icon('minus') ?></button>
                                    <span class="w-7 text-center text-sm font-semibold tabular-nums" x-text="qty[<?= $t['id'] ?>]" aria-live="polite">0</span>
                                    <button type="button" @click="inc(tiers[<?= $i ?>])" :disabled="qty[<?= $t['id'] ?>] >= Math.min(<?= $t['max'] ?>, <?= $avail ?>)" class="btn btn-ghost btn-sm btn-icon" aria-label="Tambah <?= esc($t['name']) ?>"><?= icon('plus') ?></button>
                                </div>
                            <?php endif ?>
                        </div>
                        <p x-cloak x-show="qty[<?= $t['id'] ?>] >= <?= $t['max'] ?>" class="mt-2 text-xs text-amber-600">Maksimal <?= $t['max'] ?> tiket per pesanan.</p>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="sticky bottom-0 rounded-b-xl border-t border-stone-100 bg-stone-50 p-5">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-stone-500" x-text="count > 0 ? count + ' tiket' : 'Belum ada tiket dipilih'">Belum ada tiket dipilih</span>
                    <span class="text-lg font-bold" x-text="rupiah(subtotal)">Rp0</span>
                </div>
                <a :href="count ? '<?= url_to('checkout', $ev['slug']) ?>?' + query : null"
                   class="btn btn-primary btn-lg mt-4 w-full" :class="!count && 'pointer-events-none opacity-50'" :aria-disabled="!count">
                    Pesan Sekarang <?= icon('arrow-right') ?>
                </a>
                <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-stone-500"><?= icon('lock', 'size-3.5') ?> Stok dikunci 15 menit setelah pesanan dibuat</p>
            </div>
        </div>
    </aside>

    <!-- Bar bawah (mobile) -->
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-white/95 p-3 backdrop-blur lg:hidden">
        <div class="flex items-center gap-3">
            <div class="flex-1">
                <p class="text-xs text-stone-500" x-text="count ? count + ' tiket dipilih' : 'Mulai dari'">Mulai dari</p>
                <p class="font-bold" x-text="count ? rupiah(subtotal) : '<?= rupiah($ev['min_price']) ?>'"><?= rupiah($ev['min_price']) ?></p>
            </div>
            <a x-show="!count" href="#tiket" class="btn btn-primary btn-lg">Pilih Tiket</a>
            <a x-cloak x-show="count" :href="'<?= url_to('checkout', $ev['slug']) ?>?' + query" class="btn btn-primary btn-lg">Pesan <?= icon('arrow-right') ?></a>
        </div>
    </div>
</div>

<?php if ($related): ?>
<section class="container-page pb-24 lg:pb-6">
    <h2 class="text-xl font-bold tracking-tight">Acara serupa</h2>
    <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($related as $r): ?><?= view('partials/event_card', ['ev' => $r]) ?><?php endforeach ?>
    </div>
</section>
<?php endif ?>

<?= $this->endSection() ?>
