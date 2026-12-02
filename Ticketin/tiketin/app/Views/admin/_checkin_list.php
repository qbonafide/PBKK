<?php
$res = [
    'success' => ['bg-emerald-100 text-emerald-600', 'check', 'badge-green', 'Berhasil'],
    'used'    => ['bg-amber-100 text-amber-600', 'repeat', 'badge-amber', 'Sudah digunakan'],
    'invalid' => ['bg-rose-100 text-rose-600', 'x', 'badge-red', 'Tidak valid'],
];
?>
<ul class="divide-y divide-stone-100">
    <?php foreach ($checkins as $c): [$bg, $ic, $badge, $label] = $res[$c['result']]; ?>
        <li class="flex items-center gap-3 px-5 py-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full <?= $bg ?>"><?= icon($ic, 'size-4') ?></span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium"><?= esc($c['attendee']) ?></p>
                <p class="font-mono text-xs text-stone-500"><?= esc($c['ticket']) ?> · <?= esc($c['tier']) ?></p>
            </div>
            <span class="badge <?= $badge ?> hidden sm:inline-flex"><?= $label ?></span>
            <span class="font-mono text-xs tabular-nums text-stone-500"><?= $c['time'] ?></span>
        </li>
    <?php endforeach ?>
</ul>
