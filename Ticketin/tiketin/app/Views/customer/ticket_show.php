<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<div class="container-page max-w-md py-8" x-data="{ bright: false }">
    <div class="flex items-center justify-between">
        <a href="<?= url_to('customer.tickets') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-stone-900"><?= icon('arrow-left', 'size-4') ?> Tiket Saya</a>
        <?= status_badge($t['status']) ?>
    </div>

    <!-- E-Ticket -->
    <article class="mt-5 overflow-hidden rounded-3xl bg-white shadow-lift ring-1 ring-stone-200" aria-label="E-ticket">
        <div class="relative h-36">
            <img src="<?= unsplash($ev['image'], 800, 300) ?>" alt="" class="size-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-stone-950/85 via-stone-950/30 to-transparent"></div>
            <div class="absolute inset-x-5 bottom-4 text-white">
                <p class="text-[11px] font-semibold uppercase tracking-widest text-white/70">E-Ticket · <?= esc($ev['category_name']) ?></p>
                <h1 class="mt-1 text-lg font-bold leading-snug"><?= esc($ev['name']) ?></h1>
            </div>
        </div>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-4 p-5 text-sm">
            <div><dt class="text-xs text-stone-500">Tanggal</dt><dd class="font-semibold"><?= tgl($t['date'], 'day') ?>, <?= tgl($t['date']) ?></dd></div>
            <div><dt class="text-xs text-stone-500">Waktu</dt><dd class="font-semibold"><?= $ev['start'] ?> – <?= $ev['end'] ?> WIB</dd></div>
            <div class="col-span-2"><dt class="text-xs text-stone-500">Lokasi</dt><dd class="font-semibold"><?= esc($ev['venue']) ?></dd><dd class="text-xs text-stone-500"><?= esc($ev['address']) ?></dd></div>
            <div><dt class="text-xs text-stone-500">Nama peserta</dt><dd class="font-semibold"><?= esc($t['attendee']) ?></dd></div>
            <div><dt class="text-xs text-stone-500">Kategori</dt><dd class="font-semibold"><?= esc($t['tier']) ?></dd></div>
        </dl>

        <div class="ticket-notch px-5"><div class="divider-dashed"></div></div>

        <div class="flex flex-col items-center p-6">
            <div class="relative rounded-2xl border border-stone-200 p-3 transition" :class="bright && 'scale-110 shadow-lift'">
                <div class="size-52 <?= $t['status'] === 'used' ? 'opacity-15' : '' ?>" data-qr="<?= esc($t['token']) ?>"></div>
                <?php if ($t['status'] === 'used'): ?>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="-rotate-12 rounded-md border-2 border-sky-600 px-3 py-1 text-lg font-extrabold uppercase text-sky-700">Sudah digunakan</span>
                        <span class="mt-3 text-xs text-stone-500">Check-in <?= tgl($t['checkin']) ?>, <?= jam($t['checkin']) ?></span>
                    </div>
                <?php endif ?>
            </div>
            <p class="mt-4 font-mono text-sm font-semibold tracking-widest"><?= $t['code'] ?></p>
            <p class="mt-1 text-xs text-stone-500">Booking <?= $t['booking'] ?></p>
            <?php if ($t['status'] === 'valid'): ?>
                <p class="mt-4 flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700"><?= icon('shield-check', 'size-3.5') ?> Tunjukkan QR ini ke petugas saat masuk</p>
            <?php endif ?>
        </div>
    </article>

    <div class="mt-5 grid grid-cols-3 gap-2">
        <a href="<?= url_to('customer.ticket.pdf', $t['code']) ?>" class="btn btn-outline flex-col !h-auto py-3 text-xs"><?= icon('download') ?> Unduh PDF</a>
        <button class="btn btn-outline flex-col !h-auto py-3 text-xs" x-data @click="$copy('<?= esc($t['code'], 'js') ?>', 'Kode tiket disalin')"><?= icon('copy') ?> Salin Kode</button>
        <button class="btn btn-outline flex-col !h-auto py-3 text-xs" @click="bright = !bright"><?= icon('maximize') ?> Perbesar QR</button>
    </div>
    <a href="<?= url_to('customer.booking', $t['booking']) ?>" class="btn btn-ghost mt-2 w-full"><?= icon('receipt-text') ?> Lihat detail transaksi</a>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/qrcode.js') ?>"></script>
<?= $this->endSection() ?>
