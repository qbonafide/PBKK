<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/_header', ['title' => 'Pemesanan', 'subtitle' => 'Semua booking beserta statusnya. Booking yang belum dibayar otomatis kedaluwarsa setelah ' . (int) setting('payment_expiry') . ' menit.']) ?>

<div class="mb-4 flex gap-2 overflow-x-auto">
    <?php foreach (['' => 'Semua', 'pending' => 'Menunggu', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'refunded' => 'Dikembalikan'] as $k => $l):
        $n = $k ? ($counts[$k] ?? 0) : array_sum($counts);
        $qs = http_build_query(array_filter(['status' => $k, 'event' => $event ?: '', 'q' => $q])); ?>
        <a href="?<?= $qs ?>" class="chip shrink-0 <?= $filter === $k ? 'active' : '' ?>"><?= $l ?> <span class="text-xs opacity-60"><?= number_format($n, 0, ',', '.') ?></span></a>
    <?php endforeach ?>
</div>

<div class="card overflow-hidden" x-data="{ detail: null }">
    <?= view('admin/_table_toolbar', [
        'placeholder' => 'Cari kode booking, nama, atau email…',
        'q'           => $q,
        'keep'        => ['status' => $filter],
        'filters'     => ['event' => ['label' => 'Acara', 'options' => array_column($events, 'name', 'id'), 'value' => $event ?: '']],
    ]) ?>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Kode</th><th>Pemesan</th><th>Acara</th><th>Tiket</th><th>Total</th><th>Status</th><th>Dibuat</th><th class="w-0"></th></tr></thead>
            <tbody>
            <?php foreach ($list as $b): ?>
                <tr class="cursor-pointer" tabindex="0" @keydown.enter="$el.click()"
                    @click="detail = <?= esc(json_encode([
                        'id' => $b['id'], 'code' => $b['code'], 'user' => $b['user'], 'email' => $b['email'], 'phone' => $b['phone'], 'event' => $b['event']['name'], 'items' => $b['items'],
                        'fee' => $b['admin_fee'], 'total' => $b['total'], 'method' => $b['method'], 'status' => $b['status'],
                        'created' => tgl($b['created']) . ', ' . jam($b['created']), 'paid' => $b['paid_at'] ? tgl($b['paid_at']) . ', ' . jam($b['paid_at']) : null,
                        'expires' => $b['status'] === 'pending' ? jam($b['expired_at']) : null,
                        'cancel' => url_to('admin.bookings.cancel', $b['id']), 'refund' => url_to('admin.bookings.refund', $b['id']),
                    ]), 'attr') ?>">
                    <td class="font-mono text-xs font-semibold text-stone-900"><?= $b['code'] ?></td>
                    <td><p class="font-medium text-stone-900"><?= esc($b['user']) ?></p><p class="text-xs text-stone-500"><?= esc($b['email']) ?></p></td>
                    <td class="max-w-52 truncate"><?= esc($b['event']['name']) ?></td>
                    <td class="whitespace-nowrap"><?= esc(implode(', ', array_map(static fn ($i) => $i['qty'] . '× ' . $i['tier'], $b['items']))) ?></td>
                    <td class="font-semibold tabular-nums text-stone-900"><?= rupiah($b['total']) ?></td>
                    <td><?= status_badge($b['status']) ?></td>
                    <td class="whitespace-nowrap text-stone-500"><?= tgl($b['created'], 'dm') ?>, <?= jam($b['created']) ?></td>
                    <td><?= icon('chevron-right', 'size-4 text-stone-400') ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (! $list): ?><tr><td colspan="8" class="py-12 text-center text-stone-500">Tidak ada pemesanan yang cocok.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?= view('admin/_pagination') ?>

    <!-- Drawer detail -->
    <div x-cloak x-show="detail" class="fixed inset-0 z-[70]" role="dialog" aria-modal="true" @keydown.escape.window="detail = null">
        <div x-show="detail" x-transition.opacity class="absolute inset-0 bg-stone-950/40" @click="detail = null"></div>
        <aside x-show="detail" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-x-full"
               class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl">
            <template x-if="detail">
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                        <div><p class="text-xs text-stone-500">Detail pemesanan</p><p class="font-mono font-semibold" x-text="detail.code"></p></div>
                        <button class="btn btn-ghost btn-icon btn-sm" @click="detail = null" aria-label="Tutup">✕</button>
                    </div>
                    <div class="flex-1 space-y-6 overflow-y-auto p-6 text-sm">
                        <dl class="grid grid-cols-2 gap-4">
                            <div><dt class="text-xs text-stone-500">Pemesan</dt><dd class="font-semibold" x-text="detail.user"></dd><dd class="text-xs text-stone-500" x-text="detail.email"></dd><dd class="text-xs text-stone-500" x-text="detail.phone"></dd></div>
                            <div><dt class="text-xs text-stone-500">Dibuat</dt><dd class="font-semibold" x-text="detail.created"></dd></div>
                            <div class="col-span-2"><dt class="text-xs text-stone-500">Acara</dt><dd class="font-semibold" x-text="detail.event"></dd></div>
                            <div><dt class="text-xs text-stone-500">Metode bayar</dt><dd class="font-semibold" x-text="detail.method"></dd></div>
                            <div><dt class="text-xs text-stone-500">Status</dt><dd class="font-semibold" x-text="{pending:'Menunggu pembayaran',paid:'Lunas',expired:'Kedaluwarsa',cancelled:'Dibatalkan',refunded:'Dikembalikan'}[detail.status]"></dd></div>
                        </dl>
                        <div class="rounded-xl border border-stone-200">
                            <template x-for="it in detail.items"><div class="flex justify-between px-4 py-3"><span x-text="it.tier + ' × ' + it.qty"></span><span x-text="rupiah(it.price * it.qty)"></span></div></template>
                            <div class="flex justify-between border-t border-stone-100 px-4 py-3 text-stone-600"><span>Biaya layanan</span><span x-text="rupiah(detail.fee)"></span></div>
                            <div class="flex justify-between border-t border-stone-200 px-4 py-3 font-bold"><span>Total</span><span x-text="rupiah(detail.total)"></span></div>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Riwayat</p>
                            <ol class="mt-3 space-y-3 border-l border-stone-200 pl-4">
                                <li class="relative"><span class="absolute -left-[21px] top-1 size-2.5 rounded-full bg-stone-300 ring-4 ring-white"></span><p class="font-medium">Booking dibuat</p><p class="text-xs text-stone-500" x-text="detail.created + ' · stok direservasi'"></p></li>
                                <li class="relative" x-show="detail.status === 'pending'"><span class="absolute -left-[21px] top-1 size-2.5 rounded-full bg-amber-400 ring-4 ring-white"></span><p class="font-medium">Menunggu pembayaran</p><p class="text-xs text-stone-500" x-text="'Batas waktu ' + detail.expires"></p></li>
                                <li class="relative" x-show="detail.paid"><span class="absolute -left-[21px] top-1 size-2.5 rounded-full bg-emerald-500 ring-4 ring-white"></span><p class="font-medium">Pembayaran terverifikasi</p><p class="text-xs text-stone-500" x-text="detail.paid + ' · e-ticket diterbitkan'"></p></li>
                                <li class="relative" x-show="detail.status === 'expired'"><span class="absolute -left-[21px] top-1 size-2.5 rounded-full bg-stone-400 ring-4 ring-white"></span><p class="font-medium">Kedaluwarsa</p><p class="text-xs text-stone-500">Stok dilepas otomatis</p></li>
                                <li class="relative" x-show="detail.status === 'cancelled'"><span class="absolute -left-[21px] top-1 size-2.5 rounded-full bg-rose-400 ring-4 ring-white"></span><p class="font-medium">Dibatalkan</p><p class="text-xs text-stone-500">Stok dilepas</p></li>
                                <li class="relative" x-show="detail.status === 'refunded'"><span class="absolute -left-[21px] top-1 size-2.5 rounded-full bg-teal-500 ring-4 ring-white"></span><p class="font-medium">Dana dikembalikan</p><p class="text-xs text-stone-500">E-ticket dibatalkan</p></li>
                            </ol>
                        </div>
                    </div>
                    <div class="flex gap-2 border-t border-stone-100 p-4" x-show="detail.status === 'paid' || detail.status === 'pending'">
                        <button class="btn btn-outline flex-1 text-rose-600" x-show="detail.status === 'paid'" @click="$dispatch('confirm', { title: 'Proses refund?', body: 'E-ticket pada booking ini dibatalkan dan stok terjual dikembalikan. Tidak bisa dilakukan jika ada tiket yang sudah dipakai.', action: 'Refund', url: detail.refund, danger: true })">Refund</button>
                        <button class="btn btn-outline flex-1 text-rose-600" x-show="detail.status === 'pending'" @click="$dispatch('confirm', { title: 'Batalkan booking?', body: 'Stok tiket yang direservasi akan dilepas.', action: 'Batalkan booking', url: detail.cancel, danger: true })">Batalkan</button>
                    </div>
                </div>
            </template>
        </aside>
    </div>
</div>

<?= $this->endSection() ?>
