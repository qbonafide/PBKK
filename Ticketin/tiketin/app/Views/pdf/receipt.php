<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: Helvetica, Arial, sans-serif; color: #1c1917; font-size: 11px; }
    .brand { color: #bc4529; font-weight: bold; font-size: 16px; }
    h1 { font-size: 16px; margin: 14px 0 2px; }
    .muted { color: #78716c; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    td { padding: 6px 0; border-bottom: 1px solid #e7e5e4; }
    .r { text-align: right; }
    .total td { font-weight: bold; font-size: 13px; border-bottom: 0; padding-top: 10px; }
    .paid { display: inline-block; margin-top: 8px; padding: 3px 10px; border-radius: 10px; background: #d1fae5; color: #047857; font-weight: bold; font-size: 10px; }
</style>
</head>
<body>
<div class="brand">tiketin.</div>
<h1>Bukti Transaksi</h1>
<div class="muted">No. booking <?= esc($b['code']) ?> · <?= tgl($b['created'], 'long') ?></div>
<span class="paid"><?= $b['status'] === 'refunded' ? 'DIKEMBALIKAN' : 'LUNAS' ?></span>

<table>
    <tr><td class="muted">Acara</td><td class="r"><?= esc($b['event']['name']) ?></td></tr>
    <tr><td class="muted">Tanggal acara</td><td class="r"><?= tgl($b['event']['date'], 'long') ?>, <?= $b['event']['start'] ?> WIB</td></tr>
    <tr><td class="muted">Pemesan</td><td class="r"><?= esc($b['user']) ?> (<?= esc($b['email']) ?>)</td></tr>
    <tr><td class="muted">Metode pembayaran</td><td class="r"><?= esc($b['method']) ?></td></tr>
    <tr><td class="muted">Referensi</td><td class="r"><?= esc($payment['payment_reference'] ?? '-') ?></td></tr>
    <tr><td class="muted">Dibayar</td><td class="r"><?= $b['paid_at'] ? tgl($b['paid_at']) . ', ' . jam($b['paid_at']) : '-' ?></td></tr>
</table>

<table>
    <?php foreach ($b['items'] as $it): ?>
        <tr><td><?= esc($it['tier']) ?> × <?= $it['qty'] ?></td><td class="r"><?= rupiah($it['price'] * $it['qty']) ?></td></tr>
    <?php endforeach ?>
    <tr><td>Biaya layanan</td><td class="r"><?= rupiah($b['admin_fee']) ?></td></tr>
    <tr class="total"><td>Total</td><td class="r"><?= rupiah($b['total']) ?></td></tr>
</table>
<p class="muted" style="margin-top:18px">Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.</p>
</body>
</html>
