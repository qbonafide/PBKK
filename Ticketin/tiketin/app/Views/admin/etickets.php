<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/_header', ['title' => 'E-Ticket & Peserta', 'subtitle' => 'Daftar tiket yang sudah diterbitkan beserta status validasinya.']) ?>

<?php if (! $events): ?>
    <div class="card flex flex-col items-center px-6 py-16 text-center"><p class="font-semibold">Belum ada acara</p><p class="mt-1 text-sm text-stone-500">E-ticket akan muncul setelah ada pembayaran yang lunas.</p></div>
<?php else: ?>
<form method="get" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
    <label class="sr-only" for="ev-pick">Pilih acara</label>
    <select id="ev-pick" name="event" class="input sm:w-96" onchange="this.form.requestSubmit()">
        <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $e['id'] === $event ? 'selected' : '' ?>><?= esc($e['name']) ?> — <?= tgl($e['date']) ?></option><?php endforeach ?>
    </select>
    <div class="flex gap-4 text-sm text-stone-600 sm:ml-auto">
        <span><span class="font-semibold text-stone-900"><?= number_format(array_sum($counts), 0, ',', '.') ?></span> diterbitkan</span>
        <span><span class="font-semibold text-emerald-700"><?= number_format($counts['used'] ?? 0, 0, ',', '.') ?></span> check-in</span>
        <span><span class="font-semibold text-rose-600"><?= number_format($counts['cancelled'] ?? 0, 0, ',', '.') ?></span> dibatalkan</span>
    </div>
</form>

<div class="card overflow-hidden">
    <?php ob_start(); ?>
        <a href="<?= url_to('admin.reports.export', 'attendees', 'xlsx') ?>?event=<?= $event ?>&from=2020-01-01&to=<?= date('Y-m-d') ?>" class="btn btn-outline"><?= icon('file-spreadsheet') ?> Excel</a>
        <a href="<?= url_to('admin.reports.export', 'attendees', 'pdf') ?>?event=<?= $event ?>&from=2020-01-01&to=<?= date('Y-m-d') ?>" class="btn btn-outline"><?= icon('file-text') ?> PDF</a>
    <?php $exports = ob_get_clean(); ?>
    <?= view('admin/_table_toolbar', [
        'placeholder' => 'Cari kode tiket, nama, atau email…',
        'q'           => $q,
        'keep'        => ['event' => $event],
        'filters'     => ['status' => ['label' => 'Status', 'options' => ['valid' => 'Valid', 'used' => 'Sudah digunakan', 'cancelled' => 'Dibatalkan'], 'value' => $status]],
        'exports'     => $exports,
    ]) ?>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Kode tiket</th><th>Peserta</th><th>Kategori</th><th>Booking</th><th>Diterbitkan</th><th>Status</th><th>Check-in</th><th class="w-0"></th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td class="font-mono text-xs font-semibold text-stone-900"><?= esc($t['code']) ?></td>
                    <td><div class="flex items-center gap-3"><?= avatar($t['attendee'], 'size-8 text-[11px]') ?><div><p class="font-medium text-stone-900"><?= esc($t['attendee']) ?></p><p class="text-xs text-stone-500"><?= esc($t['email']) ?></p></div></div></td>
                    <td><?= esc($t['tier']) ?></td>
                    <td class="font-mono text-xs"><?= esc($t['booking']) ?></td>
                    <td class="whitespace-nowrap text-stone-500"><?= tgl($t['issued'], 'dm') ?>, <?= jam($t['issued']) ?></td>
                    <td><?= status_badge($t['status']) ?></td>
                    <td class="whitespace-nowrap text-stone-500"><?= $t['checkin'] ? tgl($t['checkin'], 'dm') . ', ' . jam($t['checkin']) : '—' ?></td>
                    <td><a href="<?= url_to('admin.etickets.pdf', $t['id']) ?>" class="btn btn-ghost btn-sm btn-icon" aria-label="Unduh PDF e-ticket <?= esc($t['code']) ?>"><?= icon('download') ?></a></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $tickets): ?><tr><td colspan="8" class="py-12 text-center text-stone-500">Belum ada e-ticket untuk filter ini.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?= view('admin/_pagination') ?>
</div>
<?php endif ?>

<?= $this->endSection() ?>
