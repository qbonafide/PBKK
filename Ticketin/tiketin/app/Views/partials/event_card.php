<?php
/** @var array $ev */
$pct     = $ev['quota'] ? round(($ev['quota'] - $ev['available']) / $ev['quota'] * 100) : 0;
$soldOut = $ev['available'] <= 0;
?>
<a href="<?= url_to('events.show', $ev['slug']) ?>" class="group spotlight card flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-lift">
    <div class="relative aspect-[16/10] overflow-hidden bg-stone-100">
        <img src="<?= unsplash($ev['image'], 640, 400) ?>" alt="<?= esc($ev['name']) ?>" loading="lazy"
             class="size-full object-cover transition duration-500 group-hover:scale-105">
        <div class="absolute left-3 top-3 flex flex-col items-center rounded-lg bg-white/95 px-2.5 py-1.5 text-center shadow-sm backdrop-blur">
            <span class="text-[10px] font-bold tracking-wider text-sand-600"><?= tgl($ev['date'], 'month') ?></span>
            <span class="text-lg font-extrabold leading-none"><?= tgl($ev['date'], 'd') ?></span>
        </div>
        <?php if ($soldOut): ?>
            <span class="badge absolute right-3 top-3 bg-stone-900/85 text-white ring-0">Habis Terjual</span>
        <?php elseif ($pct >= 85): ?>
            <span class="badge absolute right-3 top-3 bg-stone-900/90 text-sand-200 ring-0"><?= icon('flame') ?> Hampir habis</span>
        <?php endif ?>
    </div>
    <div class="flex flex-1 flex-col p-4">
        <p class="text-xs font-medium text-brand-600"><?= esc($ev['category_name']) ?></p>
        <h3 class="mt-1 line-clamp-2 font-semibold leading-snug text-stone-900 group-hover:text-brand-700"><?= esc($ev['name']) ?></h3>
        <div class="mt-2 space-y-1 text-sm text-stone-500">
            <p class="flex items-center gap-1.5"><?= icon('calendar', 'size-3.5') ?> <?= tgl($ev['date'], 'day') ?>, <?= tgl($ev['date']) ?> · <?= $ev['start'] ?></p>
            <p class="flex items-center gap-1.5"><?= icon('map-pin', 'size-3.5') ?> <span class="truncate"><?= esc($ev['venue']) ?>, <?= esc($ev['city']) ?></span></p>
        </div>
        <div class="mt-auto flex items-end justify-between pt-4">
            <div>
                <p class="text-xs text-stone-500">Mulai dari</p>
                <p class="font-bold text-stone-900"><?= rupiah($ev['min_price']) ?></p>
            </div>
            <span class="flex size-9 items-center justify-center rounded-full bg-stone-100 text-stone-600 transition group-hover:bg-brand-600 group-hover:text-white"><?= icon('arrow-up-right', 'size-4') ?></span>
        </div>
    </div>
</a>
