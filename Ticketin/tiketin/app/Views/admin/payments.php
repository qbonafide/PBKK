<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/_header', ['title' => 'Pembayaran', 'subtitle' => 'Status pembayaran diperbarui otomatis dari callback payment gateway (sandbox).']) ?>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ([
        ['Berhasil hari ini', rupiah_short((float) $stats['today']['amt']), 'circle-check', 'bg-emerald-50 text-emerald-600', number_format((int) $stats['today']['n'], 0, ',', '.') . ' transaksi'],
        ['Menunggu', number_format((int) $stats['pending']['n'], 0, ',', '.'), 'clock', 'bg-amber-50 text-amber-600', idr((float) $stats['pending']['amt']) . ' belum dibayar'],
        ['Gagal / kedaluwarsa', number_format($stats['bad'], 0, ',', '.'), 'circle-x', 'bg-rose-50 text-rose-600', '30 hari terakhir'],
        ['Tingkat keberhasilan', number_format($stats['rate'], 1, ',', '.') . '%', 'activity', 'bg-brand-50 text-brand-600', 'Target ≥ 95%'],
    ] as [$l, $v, $ic, $c, $n]): ?>
        <div class="card flex items-start gap-4 p-5">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl <?= $c ?>"><?= icon($ic, 'size-5') ?></span>
            <div><p class="text-sm text-stone-500"><?= $l ?></p><p class="text-xl font-bold tabular-nums"><?= $v ?></p><p class="text-xs text-stone-500"><?= $n ?></p></div>
        </div>
    <?php endforeach ?>
</div>

<div class="card overflow-hidden" x-data="{ logs: null, ref: '' }">
    <?= view('admin/_table_toolbar', [
        'placeholder' => 'Cari referensi, kode booking, nama…',
        'q'           => $q,
        'filters'     => ['status' => ['label' => 'Status', 'options' => ['pending' => 'Menunggu', 'paid' => 'Lunas', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa', 'refunded' => 'Dikembalikan'], 'value' => $status]],
    ]) ?>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Referensi</th><th>Booking</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Dibayar</th><th>Verifikasi</th><th class="w-0"></th></tr></thead>
            <tbody>
            <?php foreach ($list as $p): ?>
                <tr>
                    <td class="font-mono text-xs text-stone-900"><?= esc($p['payment_reference']) ?></td>
                    <td><p class="font-mono text-xs font-semibold text-stone-900"><?= esc($p['booking_code']) ?></p><p class="text-xs text-stone-500"><?= esc($p['customer_name']) ?></p></td>
                    <td class="whitespace-nowrap"><?= esc(\App\Services\PaymentService::methodName($p['payment_method'])) ?></td>
                    <td class="font-semibold tabular-nums text-stone-900"><?= rupiah((float) $p['amount']) ?></td>
                    <td><?= status_badge($p['payment_status']) ?></td>
                    <td class="whitespace-nowrap text-stone-500"><?= $p['paid_at'] ? tgl($p['paid_at'], 'dm') . ', ' . jam($p['paid_at']) : '—' ?></td>
                    <td class="whitespace-nowrap">
                        <?php if ($p['verified_by']): ?>
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-sand-700"><?= icon('user-check', 'size-3.5') ?> Manual</span>
                        <?php elseif ($p['valid_logs']): ?>
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600"><?= icon('shield-check', 'size-3.5') ?> Signature valid</span>
                        <?php elseif (in_array($p['payment_status'], ['paid', 'refunded'], true)): ?>
                            <span class="inline-flex items-center gap-1 text-xs text-stone-500"><?= icon('circle-check', 'size-3.5') ?> <?= $p['payment_method'] === 'free' ? 'Gratis' : 'Data awal' ?></span>
                        <?php else: ?>
                            <span class="text-xs text-stone-400">—</span>
                        <?php endif ?>
                    </td>
                    <td class="whitespace-nowrap">
                        <?php if ($p['payment_status'] === 'pending'): ?>
                            <button class="btn btn-soft btn-sm" @click="$dispatch('confirm', { title: 'Verifikasi manual?', body: 'Gunakan hanya jika bukti transfer sudah dicek. Status menjadi Lunas dan e-ticket diterbitkan.', action: 'Verifikasi', url: '<?= url_to('admin.payments.verify', $p['id']) ?>' })">Verifikasi</button>
                        <?php endif ?>
                        <button class="btn btn-ghost btn-sm" @click="ref = '<?= esc($p['payment_reference'], 'js') ?>'; logs = 'loading'; fetch('<?= url_to('admin.payments.logs', $p['id']) ?>').then(r => r.json()).then(d => logs = d)"><?= icon('file-json') ?> Log</button>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $list): ?><tr><td colspan="8" class="py-12 text-center text-stone-500">Tidak ada pembayaran yang cocok.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?= view('admin/_pagination', ['page' => $page, 'pages' => $pages, 'total' => $total]) ?>

    <!-- Modal log callback -->
    <div x-cloak x-show="logs !== null" class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true" @keydown.escape.window="logs = null">
        <div class="absolute inset-0 bg-stone-950/40" @click="logs = null"></div>
        <div class="relative flex max-h-[80vh] w-full max-w-2xl flex-col rounded-2xl bg-white shadow-lift">
            <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                <div><h2 class="font-semibold">Log callback</h2><p class="font-mono text-xs text-stone-500" x-text="ref"></p></div>
                <button class="btn btn-ghost btn-icon btn-sm" @click="logs = null" aria-label="Tutup">✕</button>
            </div>
            <div class="overflow-y-auto p-6 text-sm">
                <p x-show="logs === 'loading'" class="text-stone-500">Memuat…</p>
                <p x-show="Array.isArray(logs) && !logs.length" class="text-stone-500">Belum ada callback untuk pembayaran ini.</p>
                <template x-for="l in (Array.isArray(logs) ? logs : [])" :key="l.event_id">
                    <div class="mb-4 rounded-xl border border-stone-200">
                        <div class="flex flex-wrap items-center gap-2 border-b border-stone-100 px-4 py-2 text-xs">
                            <span class="font-mono font-semibold" x-text="l.event_id"></span>
                            <span class="badge" :class="l.signature_valid ? 'badge-green' : 'badge-red'" x-text="l.signature_valid ? 'Signature valid' : 'Signature tidak valid'"></span>
                            <span class="badge badge-gray" x-text="l.result"></span>
                            <span class="ml-auto text-stone-500" x-text="l.processed_at"></span>
                        </div>
                        <pre class="overflow-x-auto bg-stone-50 p-4 text-xs" x-text="JSON.stringify(l.payload, null, 2)"></pre>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
