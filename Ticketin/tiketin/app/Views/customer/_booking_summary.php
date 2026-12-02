<aside class="lg:sticky lg:top-24 lg:self-start">
    <div class="card overflow-hidden">
        <img src="<?= unsplash($ev['image'], 700, 300) ?>" alt="" class="aspect-[7/3] w-full object-cover">
        <div class="p-5">
            <p class="font-semibold leading-snug"><?= esc($ev['name']) ?></p>
            <p class="mt-1 flex items-center gap-1.5 text-xs text-stone-500"><?= icon('calendar', 'size-3.5') ?> <?= tgl($ev['date'], 'long') ?> · <?= $ev['start'] ?></p>
            <p class="flex items-center gap-1.5 text-xs text-stone-500"><?= icon('map-pin', 'size-3.5') ?> <?= esc($ev['venue']) ?></p>
        </div>
        <dl class="space-y-2.5 border-t border-stone-100 p-5 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-stone-500">Kode booking</dt><dd class="font-mono font-semibold"><?= $booking['code'] ?></dd></div>
            <div class="flex justify-between gap-3"><dt class="text-stone-500">Status</dt><dd><?= status_badge($booking['status']) ?></dd></div>
            <div class="flex justify-between gap-3"><dt class="text-stone-500">Dibuat</dt><dd><?= tgl($booking['created']) ?>, <?= date('H:i', strtotime($booking['created'])) ?></dd></div>
            <div class="divider-dashed !my-4"></div>
            <?php foreach ($booking['items'] as $it): ?>
                <div class="flex justify-between gap-3"><dt class="text-stone-600"><?= esc($it['tier']) ?> × <?= $it['qty'] ?></dt><dd><?= rupiah($it['price'] * $it['qty']) ?></dd></div>
            <?php endforeach ?>
            <div class="flex justify-between gap-3"><dt class="text-stone-600">Biaya layanan</dt><dd><?= rupiah($booking['admin_fee']) ?></dd></div>
            <div class="flex justify-between gap-3 border-t border-stone-200 pt-3"><dt class="font-semibold">Total</dt><dd class="text-lg font-bold"><?= rupiah($total) ?></dd></div>
        </dl>
    </div>
    <p class="mt-4 text-center text-xs text-stone-500">Butuh bantuan? <a href="mailto:bantuan@tiketin.id" class="font-medium text-brand-600 hover:underline">Hubungi kami</a></p>
</aside>
