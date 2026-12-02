<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?= view('customer/_nav', ['active' => 'customer.tickets']) ?>

<div class="container-page py-8" x-data="{ tab: 'upcoming' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-stone-100 p-1" role="tablist">
            <button role="tab" @click="tab = 'upcoming'" :aria-selected="tab === 'upcoming'" class="rounded-lg px-4 py-1.5 text-sm font-semibold transition" :class="tab === 'upcoming' ? 'bg-white shadow-sm' : 'text-stone-500'">Akan datang <span class="ml-1 text-xs text-stone-400"><?= count($upcoming) ?></span></button>
            <button role="tab" @click="tab = 'past'" :aria-selected="tab === 'past'" class="rounded-lg px-4 py-1.5 text-sm font-semibold transition" :class="tab === 'past' ? 'bg-white shadow-sm' : 'text-stone-500'">Selesai <span class="ml-1 text-xs text-stone-400"><?= count($past) ?></span></button>
        </div>
        <?php if ($pending): ?>
            <a href="<?= url_to('customer.booking', $pending['code']) ?>" class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 transition hover:bg-amber-100">
                <?= icon('clock', 'size-4') ?> 1 pesanan menunggu pembayaran <span class="font-semibold underline">Bayar sekarang</span>
            </a>
        <?php endif ?>
    </div>

    <?php foreach (['upcoming' => $upcoming, 'past' => $past] as $key => $list): ?>
        <div x-show="tab === '<?= $key ?>'" <?= $key === 'past' ? 'x-cloak' : '' ?> class="mt-6 grid gap-5 md:grid-cols-2">
            <?php foreach ($list as $t): $ev = $t['event']; ?>
                <article class="group flex overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-soft transition hover:shadow-lift <?= $key === 'past' ? 'opacity-80' : '' ?>">
                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="relative h-28 overflow-hidden">
                            <img src="<?= unsplash($ev['image'], 600, 240) ?>" alt="" class="size-full object-cover <?= $key === 'past' ? 'grayscale' : '' ?>">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                            <span class="badge absolute bottom-3 left-4 bg-white/90 text-stone-800 ring-0"><?= esc($t['tier']) ?></span>
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <h2 class="line-clamp-1 font-semibold"><?= esc($ev['name']) ?></h2>
                            <p class="mt-1 flex items-center gap-1.5 text-xs text-stone-500"><?= icon('calendar', 'size-3.5') ?> <?= tgl($t['date'], 'long') ?> · <?= $ev['start'] ?></p>
                            <p class="flex items-center gap-1.5 text-xs text-stone-500"><?= icon('map-pin', 'size-3.5') ?> <span class="truncate"><?= esc($ev['venue']) ?></span></p>
                            <div class="mt-auto flex items-center justify-between gap-2 pt-3">
                                <p class="truncate text-xs text-stone-500"><?= icon('user-round', 'inline size-3.5') ?> <?= esc($t['attendee']) ?></p>
                                <?= status_badge($t['status']) ?>
                            </div>
                        </div>
                    </div>
                    <div class="relative flex w-36 shrink-0 flex-col items-center justify-center gap-2 border-l-2 border-dashed border-stone-200 p-4">
                        <span class="absolute -left-3 -top-3 size-6 rounded-full border border-stone-200 bg-white"></span>
                        <span class="absolute -bottom-3 -left-3 size-6 rounded-full border border-stone-200 bg-white"></span>
                        <div class="relative size-24">
                            <div class="size-full <?= $t['status'] === 'used' ? 'opacity-20' : '' ?>" data-qr="<?= esc($t['token']) ?>"></div>
                            <?php if ($t['status'] === 'used'): ?><span class="absolute inset-0 flex items-center justify-center"><span class="-rotate-12 rounded border-2 border-sky-600 px-1.5 text-xs font-bold uppercase text-sky-700">Terpakai</span></span><?php endif ?>
                        </div>
                        <a href="<?= url_to('customer.ticket', $t['code']) ?>" class="btn btn-soft btn-sm w-full"><?= $key === 'past' ? 'Detail' : 'Buka' ?></a>
                    </div>
                </article>
            <?php endforeach ?>
            <?php if (! $list): ?>
                <div class="col-span-full flex flex-col items-center rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                    <span class="flex size-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-500"><?= icon('ticket', 'size-6') ?></span>
                    <h2 class="mt-4 font-semibold">Belum ada tiket</h2>
                    <p class="mt-1 text-sm text-stone-500">Tiket yang kamu beli akan muncul di sini.</p>
                    <a href="<?= url_to('events.index') ?>" class="btn btn-primary mt-6">Jelajahi acara</a>
                </div>
            <?php endif ?>
        </div>
    <?php endforeach ?>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/qrcode.js') ?>"></script>
<?= $this->endSection() ?>
