<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$subtotal = array_sum(array_map(static fn ($i) => $i['price'] * $i['qty'], $items));
$count    = array_sum(array_column($items, 'qty'));
$fee      = $subtotal > 0 ? $fee : 0;
$total    = $subtotal + $fee;
$n        = 0;
?>

<div class="container-page py-8">
    <a href="<?= url_to('events.show', $ev['slug']) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-stone-900"><?= icon('arrow-left', 'size-4') ?> Kembali ke detail acara</a>

    <!-- Stepper -->
    <ol class="mt-6 flex items-center gap-3 text-sm" aria-label="Langkah pemesanan">
        <?php foreach (['Data Pemesan', 'Pembayaran', 'E-Ticket'] as $i => $s): ?>
            <li class="flex items-center gap-2 <?= $i === 0 ? 'font-semibold text-stone-900' : 'text-stone-400' ?>" <?= $i === 0 ? 'aria-current="step"' : '' ?>>
                <span class="flex size-7 items-center justify-center rounded-full text-xs font-bold <?= $i === 0 ? 'bg-brand-600 text-white' : 'bg-stone-200 text-stone-500' ?>"><?= $i + 1 ?></span>
                <span class="<?= $i ? 'hidden sm:inline' : '' ?>"><?= $s ?></span>
            </li>
            <?php if ($i < 2): ?><li class="h-px w-8 bg-stone-300 sm:w-16" aria-hidden="true"></li><?php endif ?>
        <?php endforeach ?>
    </ol>

    <form method="post" action="<?= url_to('checkout.store', $ev['slug']) ?>" class="mt-8 grid gap-8 lg:grid-cols-[1fr_400px]"
          x-data="{ method: '<?= esc(old('method', 'bca'), 'js') ?>', same: <?= old('name') !== null && ! old('same') ? 'false' : 'true' ?>, agree: false, loading: false }" @submit="loading = true">
        <?= csrf_field() ?>
        <?php foreach ($items as $it): ?><input type="hidden" name="qty[<?= $it['id'] ?>]" value="<?= $it['qty'] ?>"><?php endforeach ?>
        <div class="space-y-6">
            <?php if (! $user): ?>
                <div class="flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4 text-sm">
                    <?= icon('info', 'size-5 shrink-0 text-brand-600') ?>
                    <p class="text-brand-900">Sudah punya akun? <a href="<?= url_to('login') ?>" class="font-semibold underline">Masuk</a> supaya data terisi otomatis dan tiket tersimpan di akunmu.</p>
                </div>
            <?php endif ?>

            <!-- Data pemesan -->
            <section class="card" aria-labelledby="pemesan">
                <div class="card-header"><h2 id="pemesan" class="card-title">Data Pemesan</h2><span class="text-xs text-stone-500">E-ticket dikirim ke email ini</span></div>
                <div class="card-body grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label" for="name">Nama lengkap</label>
                        <input id="name" name="name" class="input" value="<?= esc(old('name', $user['name'] ?? '')) ?>" placeholder="Sesuai kartu identitas" required autocomplete="name">
                    </div>
                    <div>
                        <label class="label" for="email">Email</label>
                        <input id="email" type="email" name="email" class="input" value="<?= esc(old('email', $user['email'] ?? '')) ?>" placeholder="nama@email.com" required autocomplete="email">
                    </div>
                    <div>
                        <label class="label" for="phone">Nomor HP</label>
                        <input id="phone" type="tel" name="phone" class="input" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>" placeholder="08xx-xxxx-xxxx" required autocomplete="tel">
                    </div>
                </div>
            </section>

            <!-- Data peserta -->
            <section class="card" aria-labelledby="peserta">
                <div class="card-header"><h2 id="peserta" class="card-title">Data Peserta</h2><span class="badge badge-gray"><?= $count ?> tiket</span></div>
                <div class="card-body space-y-5">
                    <p class="-mt-1 text-sm text-stone-500">Setiap tiket berlaku untuk satu peserta. Nama peserta akan tercetak di e-ticket.</p>
                    <?php foreach ($items as $it): for ($k = 0; $k < $it['qty']; $k++, $n++): ?>
                        <fieldset class="rounded-xl border border-stone-200 p-4">
                            <legend class="flex items-center gap-2 px-1 text-sm font-semibold">Peserta <?= $n + 1 ?> <span class="badge badge-brand"><?= esc($it['name']) ?></span></legend>
                            <?php if ($n === 0): ?>
                                <label class="mb-3 flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" name="same" value="1" class="checkbox" x-model="same"> Sama dengan data pemesan</label>
                            <?php endif ?>
                            <div class="grid gap-3 sm:grid-cols-2" <?= $n === 0 ? 'x-show="!same"' : '' ?>>
                                <div><label class="label" for="att-name-<?= $n ?>">Nama peserta</label><input id="att-name-<?= $n ?>" name="attendees[<?= $n ?>][name]" value="<?= esc(old("attendees.$n.name") ?? '') ?>" class="input" placeholder="Kosongkan = nama pemesan" <?= $n === 0 ? ':disabled="same"' : '' ?>></div>
                                <div><label class="label" for="att-email-<?= $n ?>">Email peserta</label><input id="att-email-<?= $n ?>" type="email" name="attendees[<?= $n ?>][email]" value="<?= esc(old("attendees.$n.email") ?? '') ?>" class="input" placeholder="Kosongkan = email pemesan" <?= $n === 0 ? ':disabled="same"' : '' ?>></div>
                            </div>
                        </fieldset>
                    <?php endfor; endforeach ?>
                </div>
            </section>

            <!-- Metode pembayaran -->
            <section class="card" aria-labelledby="bayar">
                <div class="card-header"><h2 id="bayar" class="card-title">Metode Pembayaran</h2></div>
                <div class="card-body space-y-5">
                    <?php foreach ($methods as $group => $list): ?>
                        <fieldset>
                            <legend class="text-xs font-semibold uppercase tracking-wide text-stone-500"><?= $group ?></legend>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                <?php foreach ($list as $m): ?>
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition"
                                           :class="method === '<?= $m['id'] ?>' ? 'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10' : 'border-stone-200 hover:border-stone-300'">
                                        <input type="radio" name="method" value="<?= $m['id'] ?>" x-model="method" class="sr-only">
                                        <span class="flex h-8 w-11 items-center justify-center rounded-md text-[10px] font-extrabold tracking-wide text-white <?= $m['color'] ?>"><?= $m['short'] ?></span>
                                        <span class="flex-1 text-sm font-medium"><?= $m['name'] ?></span>
                                        <span class="flex size-5 items-center justify-center rounded-full border-2 transition" :class="method === '<?= $m['id'] ?>' ? 'border-brand-600 bg-brand-600' : 'border-stone-300'">
                                            <span class="size-2 rounded-full bg-white" x-show="method === '<?= $m['id'] ?>'"></span>
                                        </span>
                                    </label>
                                <?php endforeach ?>
                            </div>
                        </fieldset>
                    <?php endforeach ?>
                </div>
            </section>
        </div>

        <!-- Ringkasan -->
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card overflow-hidden">
                <div class="flex gap-4 border-b border-stone-100 p-5">
                    <img src="<?= unsplash($ev['image'], 200, 200) ?>" alt="" class="size-16 shrink-0 rounded-lg object-cover">
                    <div class="min-w-0">
                        <p class="line-clamp-2 font-semibold leading-snug"><?= esc($ev['name']) ?></p>
                        <p class="mt-1 text-xs text-stone-500"><?= tgl($ev['date'], 'long') ?> · <?= $ev['start'] ?> WIB</p>
                        <p class="text-xs text-stone-500"><?= esc($ev['venue']) ?>, <?= esc($ev['city']) ?></p>
                    </div>
                </div>
                <div class="space-y-3 p-5 text-sm">
                    <?php foreach ($items as $it): ?>
                        <div class="flex justify-between gap-3"><span class="text-stone-600"><?= esc($it['name']) ?> <span class="text-stone-400">× <?= $it['qty'] ?></span></span><span class="font-medium"><?= rupiah($it['price'] * $it['qty']) ?></span></div>
                    <?php endforeach ?>
                    <div class="divider-dashed my-1"></div>
                    <div class="flex justify-between"><span class="text-stone-600">Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
                    <div class="flex justify-between"><span class="flex items-center gap-1 text-stone-600">Biaya layanan <span title="Biaya pemrosesan pembayaran"><?= icon('info', 'size-3.5 text-stone-400') ?></span></span><span><?= $fee ? rupiah($fee) : 'Rp0' ?></span></div>
                    <div class="flex justify-between"><span class="text-stone-600">Diskon</span><span class="text-emerald-600">−Rp0</span></div>
                    <div class="flex items-end justify-between border-t border-stone-200 pt-3">
                        <span class="font-semibold">Total bayar</span><span class="text-xl font-extrabold"><?= rupiah($total) ?></span>
                    </div>
                </div>
                <div class="space-y-3 border-t border-stone-100 bg-stone-50/60 p-5">
                    <label class="flex items-start gap-2.5 text-xs leading-relaxed text-stone-600">
                        <input type="checkbox" name="agree" value="1" class="checkbox mt-0.5" x-model="agree"> <span>Saya menyetujui <a href="#" class="font-medium text-brand-600 underline">syarat &amp; ketentuan</a> dan kebijakan refund penyelenggara.</span>
                    </label>
                    <button class="btn btn-primary btn-lg w-full" :disabled="!agree || loading">
                        <svg x-show="loading" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg>
                        <span x-text="loading ? 'Membuat pesanan…' : 'Lanjut ke Pembayaran'">Lanjut ke Pembayaran</span>
                    </button>
                    <p class="flex items-center justify-center gap-1.5 text-xs text-stone-500"><?= icon('shield-check', 'size-3.5') ?> Transaksi aman &amp; terenkripsi</p>
                </div>
            </div>
        </aside>
    </form>
</div>

<?= $this->endSection() ?>
