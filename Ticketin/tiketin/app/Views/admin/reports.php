<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/_header', ['title' => 'Laporan', 'subtitle' => 'Pilih periode dan acara, lalu unduh laporan dalam format PDF atau Excel.']) ?>
<?php $qs = http_build_query(array_filter(['from' => $f['from'], 'to' => $f['to'], 'event' => $f['event_id']])); ?>

<form method="get" class="card card-body mb-6 grid gap-4 md:grid-cols-4">
    <div><label class="label" for="r-from">Dari tanggal</label><input id="r-from" name="from" type="date" class="input" value="<?= esc($f['from']) ?>"></div>
    <div><label class="label" for="r-to">Sampai tanggal</label><input id="r-to" name="to" type="date" class="input" value="<?= esc($f['to']) ?>"></div>
    <div><label class="label" for="r-ev">Acara</label>
        <select id="r-ev" name="event" class="input"><option value="">Semua acara</option><?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $f['event_id'] === $e['id'] ? 'selected' : '' ?>><?= esc($e['name']) ?></option><?php endforeach ?></select></div>
    <div class="flex items-end"><button class="btn btn-dark w-full"><?= icon('filter') ?> Terapkan</button></div>
</form>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    <?php foreach ($types as $key => [$ic, $t, $d]): ?>
        <div class="card spotlight flex flex-col p-5">
            <div class="flex items-start justify-between">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><?= icon($ic, 'size-5') ?></span>
                <span class="text-xs font-medium text-stone-500"><?= number_format($counts[$key], 0, ',', '.') ?> baris</span>
            </div>
            <h2 class="mt-4 font-semibold"><?= $t ?></h2>
            <p class="mt-1 flex-1 text-sm text-stone-500"><?= $d ?></p>
            <div class="mt-5 flex gap-2">
                <a href="<?= url_to('admin.reports.export', $key, 'pdf') ?>?<?= $qs ?>" class="btn btn-outline btn-sm flex-1"><?= icon('file-text') ?> PDF</a>
                <a href="<?= url_to('admin.reports.export', $key, 'xlsx') ?>?<?= $qs ?>" class="btn btn-outline btn-sm flex-1"><?= icon('file-spreadsheet') ?> Excel</a>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Ringkasan pendapatan per acara</h2><span class="text-sm text-stone-500"><?= tgl($f['from']) ?> – <?= tgl($f['to']) ?></span></div>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><?php foreach ($revenue['columns'] as $i => $c): ?><th class="<?= $i ? 'text-right' : '' ?>"><?= esc($c) ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php $tot = array_fill(0, count($revenue['columns']), 0); foreach ($revenue['rows'] as $row): ?>
                <tr>
                    <?php foreach ($row as $i => $v): if ($i) { $tot[$i] += $v; } ?>
                        <td class="<?= $i ? 'text-right tabular-nums' : 'font-medium text-stone-900' ?>"><?= in_array($i, $revenue['money'], true) ? idr($v) : esc(is_int($v) ? number_format($v, 0, ',', '.') : (string) $v) ?></td>
                    <?php endforeach ?>
                </tr>
            <?php endforeach ?>
            <?php if (! $revenue['rows']): ?><tr><td colspan="<?= count($revenue['columns']) ?>" class="py-10 text-center text-stone-500">Belum ada transaksi lunas pada periode ini.</td></tr><?php endif ?>
            </tbody>
            <?php if ($revenue['rows']): ?>
            <tfoot><tr class="bg-stone-50 font-semibold">
                <td class="px-4 py-3">Total</td>
                <?php for ($i = 1; $i < count($revenue['columns']); $i++): ?><td class="px-4 py-3 text-right tabular-nums"><?= in_array($i, $revenue['money'], true) ? idr($tot[$i]) : number_format($tot[$i], 0, ',', '.') ?></td><?php endfor ?>
            </tr></tfoot>
            <?php endif ?>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
