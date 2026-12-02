<?php $u = auth_user(); ?>
<section class="border-b border-stone-200 bg-white">
    <div class="container-page pt-8">
        <div class="flex items-center gap-4">
            <?= avatar($u['name'], 'size-14 text-base') ?>
            <div>
                <p class="text-sm text-stone-500">Halo,</p>
                <h1 class="text-2xl font-bold tracking-tight"><?= esc($u['name']) ?></h1>
            </div>
        </div>
        <nav class="-mb-px mt-6 flex gap-6 overflow-x-auto" aria-label="Akun">
            <?php foreach ([
                'customer.tickets'  => ['ticket', 'Tiket Saya'],
                'customer.bookings' => ['receipt-text', 'Riwayat Pesanan'],
                'customer.profile'  => ['user-round', 'Profil'],
            ] as $route => [$ic, $label]): $on = ($active ?? '') === $route; ?>
                <a href="<?= url_to($route) ?>" class="flex shrink-0 items-center gap-2 border-b-2 pb-3 text-sm font-semibold transition <?= $on ? 'border-brand-600 text-stone-900' : 'border-transparent text-stone-500 hover:text-stone-800' ?>" <?= $on ? 'aria-current="page"' : '' ?>>
                    <?= icon($ic, 'size-4') ?> <?= $label ?>
                </a>
            <?php endforeach ?>
        </nav>
    </div>
</section>
