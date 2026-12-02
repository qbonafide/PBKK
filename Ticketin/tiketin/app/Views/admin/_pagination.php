<?php
/** Pagination: pakai $pager (CI4) atau $page/$pages manual. $total = total baris. */
$page  = isset($pager) ? $pager->getCurrentPage() : ($page ?? 1);
$pages = isset($pager) ? $pager->getPageCount() : ($pages ?? 1);
$total = isset($pager) ? $pager->getTotal() : ($total ?? 0);
$per   = isset($pager) ? $pager->getPerPage() : 20;
$link  = static function (int $p): string {
    $q         = service('request')->getGet();
    $q['page'] = $p;

    return current_url() . '?' . http_build_query($q);
};
?>
<div class="flex flex-col items-center justify-between gap-3 border-t border-stone-100 px-4 py-3 text-sm text-stone-500 sm:flex-row">
    <p><?php if ($total): ?>Menampilkan <span class="font-medium text-stone-900"><?= ($page - 1) * $per + 1 ?>–<?= min($page * $per, $total) ?></span> dari <span class="font-medium text-stone-900"><?= number_format($total, 0, ',', '.') ?></span> data<?php else: ?>Tidak ada data<?php endif ?></p>
    <?php if ($pages > 1): ?>
    <nav class="flex items-center gap-1" aria-label="Halaman">
        <a href="<?= $page > 1 ? $link($page - 1) : '#' ?>" class="btn btn-ghost btn-sm btn-icon <?= $page <= 1 ? 'pointer-events-none opacity-40' : '' ?>" aria-label="Sebelumnya"><?= icon('chevron-left') ?></a>
        <?php foreach (array_unique([1, max(1, $page - 1), $page, min($pages, $page + 1), $pages]) as $i => $p): ?>
            <?php if ($i > 0 && $p - ($prev ?? $p) > 1): ?><span class="px-1">…</span><?php endif; $prev = $p; ?>
            <a href="<?= $link($p) ?>" class="btn btn-sm btn-icon <?= $p === $page ? 'bg-stone-900 text-white' : 'btn-ghost' ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
        <?php endforeach ?>
        <a href="<?= $page < $pages ? $link($page + 1) : '#' ?>" class="btn btn-ghost btn-sm btn-icon <?= $page >= $pages ? 'pointer-events-none opacity-40' : '' ?>" aria-label="Berikutnya"><?= icon('chevron-right') ?></a>
    </nav>
    <?php endif ?>
</div>
