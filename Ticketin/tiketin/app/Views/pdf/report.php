<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #1c1917; }
    h1 { font-size: 18px; margin: 0; }
    .sub { color: #78716c; margin: 4px 0 16px; }
    .brand { color: #bc4529; font-weight: bold; font-size: 12px; margin-bottom: 8px; }
    table { width: 100%; border-collapse: collapse; page-break-inside: auto; }
    th { background: #1c1917; color: #fff; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; }
    td { padding: 6px; border-bottom: 1px solid #e7e5e4; }
    tr.z td { background: #fafaf9; }
    .r { text-align: right; }
    .foot { margin-top: 12px; color: #a8a29e; font-size: 8px; }
</style>
</head>
<body>
<div class="brand">tiketin.</div>
<h1><?= esc($title) ?></h1>
<p class="sub"><?= esc($subtitle) ?></p>
<?php $money = array_flip($data['money']); $chunks = array_chunk($data['rows'], 50); ?>
<?php foreach ($chunks ?: [[]] as $chunk): ?>
<table>
    <thead><tr><?php foreach ($data['columns'] as $i => $c): ?><th<?= isset($money[$i]) ? ' class="r"' : '' ?>><?= esc($c) ?></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php foreach ($chunk as $n => $row): ?>
        <tr<?= $n % 2 ? ' class="z"' : '' ?>><?php foreach ($row as $i => $v): ?><td<?= isset($money[$i]) || is_int($v) ? ' class="r"' : '' ?>><?= isset($money[$i]) ? 'Rp' . number_format((float) $v, 0, ',', '.') : esc((string) $v) ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
    <?php if (! $chunk): ?><tr><td colspan="<?= count($data['columns']) ?>">Tidak ada data pada periode ini.</td></tr><?php endif ?>
    </tbody>
</table>
<?php endforeach ?>
<p class="foot">Dicetak <?= date('d/m/Y H:i') ?> · <?= count($data['rows']) ?> baris<?= ! empty($data['truncated']) ? ' · ' . $data['truncated'] . ' baris lainnya tidak ditampilkan, unduh versi Excel untuk data lengkap' : '' ?></p>
</body>
</html>
