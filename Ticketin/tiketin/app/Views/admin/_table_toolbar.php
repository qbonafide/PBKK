<?php
/**
 * Toolbar tabel (GET form): pencarian + filter dropdown, auto-submit saat filter berubah.
 * $placeholder, $q, $filters = [name => ['label' => ..., 'options' => [value => label], 'value' => selected]], $keep = [name => value]
 * $exports (opsional) = HTML tombol ekspor.
 */
?>
<form method="get" class="flex flex-col gap-3 border-b border-stone-100 p-4 sm:flex-row sm:items-center">
    <?php foreach ($keep ?? [] as $k => $v): if ($v === '' || $v === null) continue; ?><input type="hidden" name="<?= esc($k) ?>" value="<?= esc((string) $v) ?>"><?php endforeach ?>
    <label class="input-icon flex-1 sm:max-w-xs">
        <span class="sr-only">Cari</span><?= icon('search') ?>
        <input type="search" name="q" value="<?= esc($q ?? '') ?>" class="input" placeholder="<?= esc($placeholder ?? 'Cari…') ?>">
    </label>
    <?php foreach ($filters ?? [] as $name => $f): ?>
        <select name="<?= esc($name) ?>" class="input sm:w-48" aria-label="<?= esc($f['label']) ?>" onchange="this.form.requestSubmit()">
            <option value=""><?= esc($f['label']) ?>: Semua</option>
            <?php foreach ($f['options'] as $val => $label): ?><option value="<?= esc((string) $val) ?>" <?= (string) $val === (string) ($f['value'] ?? '') ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select>
    <?php endforeach ?>
    <button class="btn btn-dark sm:hidden">Terapkan</button>
    <?php if (! empty($exports)): ?><div class="flex gap-2 sm:ml-auto"><?= $exports ?></div><?php endif ?>
</form>
