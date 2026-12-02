<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$items    = $booking['items'];
$subtotal = $booking['subtotal'];
$total    = $booking['total'];
$status   = $booking['status'];
$left     = max(0, strtotime((string) $booking['expired_at']) - time());
$isVa     = ($method['group'] ?? '') === 'Virtual Account';
$bank     = $method['short'] ?? '';
$steps    = $isVa ? [
    'Mobile banking ' . $bank => ['Buka aplikasi mobile banking ' . $bank . '.', 'Pilih menu Transfer → Virtual Account.', 'Masukkan nomor Virtual Account di atas.', 'Periksa nama tagihan & nominal, lalu konfirmasi dengan PIN.'],
    'ATM ' . $bank            => ['Masukkan kartu ATM dan PIN.', 'Pilih Transaksi Lainnya → Transfer → Virtual Account.', 'Masukkan nomor Virtual Account.', 'Konfirmasi pembayaran.'],
] : [
    'Aplikasi ' . ($method['name'] ?? 'e-wallet') => ['Buka aplikasi ' . ($method['name'] ?? 'e-wallet') . ' atau mobile banking yang mendukung QRIS.', 'Pilih Bayar / Scan QR.', 'Pindai kode QR di atas.', 'Periksa nominal, lalu konfirmasi pembayaran.'],
];
?>

<div class="container-page max-w-5xl py-8">
    <a href="<?= url_to('customer.bookings') ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-stone-900"><?= icon('arrow-left', 'size-4') ?> Riwayat pesanan</a>

    <?php if ($status === 'pending'): ?>
    <!-- ================= MENUNGGU PEMBAYARAN ================= -->
    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]" x-data="countdown(<?= $left ?>)" x-effect="left === 0 && setTimeout(() => location.reload(), 1200)">
        <div class="space-y-6">
            <div class="card overflow-hidden">
                <div class="flex flex-col items-center gap-2 px-6 pb-6 pt-8 text-center transition-colors" :class="urgent ? 'bg-rose-50' : 'bg-amber-50/60'">
                    <span class="flex size-12 items-center justify-center rounded-full" :class="urgent ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-600'"><?= icon('hourglass', 'size-6') ?></span>
                    <h1 class="mt-1 text-xl font-bold">Selesaikan pembayaran</h1>
                    <p class="text-sm text-stone-600">Pesanan otomatis dibatalkan dan tiket dilepas jika tidak dibayar sebelum waktu habis.</p>
                    <div class="mt-3 flex items-center gap-2 font-mono text-4xl font-bold tabular-nums" :class="urgent ? 'text-rose-600' : 'text-stone-900'" role="timer" aria-live="off">
                        <span class="rounded-lg bg-white px-3 py-1 shadow-sm" x-text="mm"><?= sprintf('%02d', intdiv($left, 60)) ?></span>:<span class="rounded-lg bg-white px-3 py-1 shadow-sm" x-text="ss"><?= sprintf('%02d', $left % 60) ?></span>
                    </div>
                    <p class="text-xs text-stone-500">Batas waktu: <?= tgl($booking['expired_at'], 'long') ?>, <?= jam($booking['expired_at']) ?> WIB</p>
                </div>

                <div class="space-y-5 p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-11 items-center justify-center rounded-md text-[10px] font-extrabold text-white <?= $method['color'] ?? 'bg-stone-800' ?>"><?= esc($method['short'] ?? '') ?></span>
                        <span class="font-semibold"><?= esc($method['name'] ?? $booking['method']) ?></span>
                    </div>

                    <?php if ($isVa): ?>
                        <div class="rounded-xl border border-stone-200 p-4">
                            <p class="text-xs text-stone-500">Nomor Virtual Account</p>
                            <div class="mt-1 flex items-center justify-between gap-3">
                                <p class="font-mono text-2xl font-bold tracking-wider"><?= esc(trim(chunk_split((string) $payment['va_number'], 4, ' '))) ?></p>
                                <button type="button" @click="$copy('<?= esc($payment['va_number'], 'js') ?>', 'Nomor VA disalin')" class="btn btn-soft btn-sm"><?= icon('copy') ?> Salin</button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-col items-center rounded-xl border border-stone-200 p-5">
                            <div class="size-44" data-qr="<?= esc('TIKETIN-SANDBOX|' . $payment['payment_reference'] . '|' . (int) $total) ?>"></div>
                            <p class="mt-3 text-xs text-stone-500">Pindai dengan aplikasi pembayaran yang mendukung QRIS</p>
                            <p class="font-mono text-xs text-stone-400"><?= esc($payment['payment_reference']) ?></p>
                        </div>
                    <?php endif ?>

                    <div class="rounded-xl border border-stone-200 p-4">
                        <p class="text-xs text-stone-500">Total pembayaran</p>
                        <div class="mt-1 flex items-center justify-between gap-3">
                            <p class="text-2xl font-bold"><?= rupiah($total) ?></p>
                            <button type="button" @click="$copy('<?= (int) $total ?>', 'Nominal disalin')" class="btn btn-soft btn-sm"><?= icon('copy') ?> Salin</button>
                        </div>
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-amber-700"><?= icon('triangle-alert', 'size-3.5') ?> Bayar tepat sesuai nominal agar terverifikasi otomatis.</p>
                    </div>

                    <div x-data="{ o: 0 }" class="divide-y divide-stone-100 rounded-xl border border-stone-200">
                        <?php $idx = -1; foreach ($steps as $label => $list): $idx++; ?>
                            <div>
                                <button type="button" @click="o = o === <?= $idx ?> ? -1 : <?= $idx ?>" class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold">
                                    Cara bayar via <?= esc($label) ?> <span class="transition" :class="o === <?= $idx ?> && 'rotate-180'"><?= icon('chevron-down', 'size-4 text-stone-400') ?></span>
                                </button>
                                <ol x-show="o === <?= $idx ?>" x-cloak class="list-decimal space-y-1.5 px-4 pb-4 pl-9 text-sm text-stone-600">
                                    <?php foreach ($list as $step): ?><li><?= esc($step) ?></li><?php endforeach ?>
                                </ol>
                            </div>
                        <?php endforeach ?>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row">
                        <a href="<?= url_to('customer.booking', $booking['code']) ?>" class="btn btn-outline flex-1"><?= icon('refresh-cw') ?> Cek status pembayaran</a>
                        <form method="post" action="<?= url_to('customer.payment.simulate', $booking['code']) ?>" class="flex-1" x-data="{ busy: false }" @submit="busy = true">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary w-full" :disabled="busy" title="Mode sandbox: mengirim notifikasi pembayaran berhasil ke webhook"><?= icon('zap') ?> <span x-text="busy ? 'Memverifikasi…' : 'Bayar (simulasi sandbox)'">Bayar (simulasi sandbox)</span></button>
                        </form>
                    </div>
                    <form method="post" action="<?= url_to('customer.booking.cancel', $booking['code']) ?>" class="text-center text-sm" x-data="{ ask: false }">
                        <?= csrf_field() ?>
                        <button type="button" x-show="!ask" @click="ask = true" class="font-medium text-stone-500 underline-offset-4 hover:text-rose-600 hover:underline">Batalkan pesanan</button>
                        <div x-show="ask" x-cloak class="flex items-center justify-center gap-2">
                            <span class="text-stone-600">Batalkan pesanan ini?</span>
                            <button class="btn btn-danger btn-sm">Ya, batalkan</button>
                            <button type="button" class="btn btn-ghost btn-sm" @click="ask = false">Tidak</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?= view('customer/_booking_summary', compact('booking', 'ev', 'subtotal', 'total')) ?>
    </div>

    <?php elseif ($status === 'paid'): ?>
    <!-- ================= LUNAS ================= -->
    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            <div class="card relative overflow-hidden p-8 text-center">
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-emerald-400 to-brand-500"></div>
                <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 ring-8 ring-emerald-50"><?= icon('check', 'size-7') ?></span>
                <h1 class="mt-4 text-2xl font-bold"><?= $justPaid ? 'Pembayaran berhasil!' : 'Pesanan lunas' ?></h1>
                <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">E-ticket sudah diterbitkan dan tersimpan di menu <span class="font-medium text-stone-900">Tiket Saya</span>. Tunjukkan QR Code saat masuk venue.</p>
                <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
                    <a href="<?= url_to('customer.tickets') ?>" class="btn btn-primary btn-lg"><?= icon('ticket') ?> Lihat E-Ticket</a>
                    <a href="<?= url_to('customer.booking.receipt', $booking['code']) ?>" class="btn btn-outline btn-lg"><?= icon('download') ?> Bukti Transaksi</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">E-Ticket dalam pesanan ini</h2><span class="badge badge-gray"><?= count($tickets) ?> tiket</span></div>
                <ul class="divide-y divide-stone-100">
                    <?php foreach ($tickets as $t): ?>
                        <li class="flex items-center gap-4 p-5">
                            <div class="size-14 shrink-0 rounded-lg border border-stone-200 p-1.5" data-qr="<?= esc($t['token']) ?>"></div>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold"><?= esc($t['attendee']) ?></p>
                                <p class="font-mono text-xs text-stone-500"><?= $t['code'] ?> · <?= esc($t['tier']) ?></p>
                            </div>
                            <?= status_badge($t['status']) ?>
                            <a href="<?= url_to('customer.ticket', $t['code']) ?>" class="btn btn-ghost btn-sm btn-icon" aria-label="Buka tiket"><?= icon('chevron-right') ?></a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
        <?= view('customer/_booking_summary', compact('booking', 'ev', 'subtotal', 'total')) ?>
    </div>

    <?php else: ?>
    <!-- ================= KEDALUWARSA / DIBATALKAN ================= -->
    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="card p-8 text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-stone-100 text-stone-500"><?= icon(['expired' => 'timer-off', 'refunded' => 'undo-2'][$status] ?? 'circle-x', 'size-7') ?></span>
            <h1 class="mt-4 text-2xl font-bold"><?= ['expired' => 'Pesanan kedaluwarsa', 'refunded' => 'Dana dikembalikan'][$status] ?? 'Pesanan dibatalkan' ?></h1>
            <p class="mx-auto mt-2 max-w-md text-sm text-stone-600">
                <?= [
                    'expired'  => 'Pembayaran tidak diterima sebelum batas waktu, sehingga tiket dikembalikan ke stok. Kamu bisa memesan ulang jika tiket masih tersedia.',
                    'refunded' => 'Pesanan ini sudah direfund dan e-ticket di dalamnya dibatalkan.',
                ][$status] ?? 'Pesanan ini sudah dibatalkan dan tiket dikembalikan ke stok.' ?>
            </p>
            <a href="<?= url_to('events.show', $ev['slug']) ?>" class="btn btn-primary btn-lg mt-6"><?= icon('rotate-ccw') ?> Pesan ulang</a>
        </div>
        <?= view('customer/_booking_summary', compact('booking', 'ev', 'subtotal', 'total')) ?>
    </div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/qrcode.js') ?>"></script>
<?php if ($justPaid): ?><script>setTimeout(() => toast('Pembayaran terverifikasi — e-ticket diterbitkan'), 400);</script><?php endif ?>
<?= $this->endSection() ?>
