<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <?php if (! empty($crumbs)): ?>
            <nav class="mb-2 flex items-center gap-1.5 text-sm text-stone-500" aria-label="Breadcrumb">
                <?php foreach ($crumbs as $label => $url): ?>
                    <a href="<?= $url ?>" class="hover:text-stone-900"><?= esc($label) ?></a><?= icon('chevron-right', 'size-3.5') ?>
                <?php endforeach ?>
                <span class="text-stone-900"><?= esc($title) ?></span>
            </nav>
        <?php endif ?>
        <h1 class="text-2xl font-bold tracking-tight"><?= esc($title) ?></h1>
        <?php if (! empty($subtitle)): ?><p class="mt-1 text-sm text-stone-500"><?= $subtitle ?></p><?php endif ?>
    </div>
    <?php if (! empty($actions)): ?><div class="flex flex-wrap items-center gap-2"><?= $actions ?></div><?php endif ?>
</div>
