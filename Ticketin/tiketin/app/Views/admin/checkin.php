<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/_header', ['title' => 'Check-in QR', 'subtitle' => 'Pindai QR Code di e-ticket peserta. Setiap tiket hanya dapat digunakan satu kali.']) ?>

<?php if (! $assigned): ?>
    <div class="card flex flex-col items-center px-6 py-16 text-center">
        <span class="flex size-14 items-center justify-center rounded-2xl bg-stone-100 text-stone-500"><?= icon('calendar-x', 'size-6') ?></span>
        <p class="mt-4 font-semibold">Tidak ada acara untuk check-in</p>
        <p class="mt-1 text-sm text-stone-500">Hanya acara yang dipublikasikan dan belum lewat yang bisa dipindai.</p>
    </div>
<?php else: ?>
<div class="grid gap-6 xl:grid-cols-[1fr_400px]" x-data="scanner(<?= $selected ?>, <?= esc(json_encode($stats), 'attr') ?>)">
    <div class="space-y-6">
        <div class="card card-body flex flex-col gap-4 sm:flex-row sm:items-center">
            <form method="get" class="flex-1">
                <label class="label" for="ev">Acara</label>
                <select id="ev" name="event" class="input" onchange="this.form.requestSubmit()">
                    <?php foreach ($assigned as $e): ?><option value="<?= $e['id'] ?>" <?= $e['id'] === $selected ? 'selected' : '' ?>><?= esc($e['name']) ?> — <?= tgl($e['date']) ?><?= $e['date'] === date('Y-m-d') ? ' (hari ini)' : '' ?></option><?php endforeach ?>
                </select>
            </form>
            <div class="grid grid-cols-3 gap-3 text-center sm:w-80">
                <div class="rounded-xl bg-emerald-50 p-3"><p class="text-xl font-bold tabular-nums text-emerald-700" x-text="stats.ok"><?= $stats['ok'] ?></p><p class="text-[11px] text-emerald-700">Masuk</p></div>
                <div class="rounded-xl bg-stone-100 p-3"><p class="text-xl font-bold tabular-nums" x-text="stats.pending"><?= $stats['pending'] ?></p><p class="text-[11px] text-stone-500">Belum</p></div>
                <div class="rounded-xl bg-rose-50 p-3"><p class="text-xl font-bold tabular-nums text-rose-700" x-text="stats.fail"><?= $stats['fail'] ?></p><p class="text-[11px] text-rose-700">Ditolak</p></div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Kamera -->
            <div class="card overflow-hidden">
                <div class="relative aspect-square bg-stone-950">
                    <video x-ref="video" class="absolute inset-0 size-full object-cover" playsinline muted x-show="camera"></video>
                    <canvas x-ref="canvas" class="hidden"></canvas>
                    <div x-show="!camera" class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center text-stone-400">
                        <?= icon('camera', 'size-10') ?>
                        <p class="mt-3 text-sm">Kamera belum aktif</p>
                        <button class="btn btn-primary mt-4" @click="startCamera()"><?= icon('camera') ?> Aktifkan kamera</button>
                        <p class="mt-3 max-w-56 text-xs text-stone-500">Kamera hanya bisa dipakai di localhost atau HTTPS.</p>
                    </div>
                    <div x-show="camera" class="pointer-events-none absolute inset-[14%]">
                        <span class="absolute left-0 top-0 size-10 rounded-tl-2xl border-l-4 border-t-4 border-white"></span>
                        <span class="absolute right-0 top-0 size-10 rounded-tr-2xl border-r-4 border-t-4 border-white"></span>
                        <span class="absolute bottom-0 left-0 size-10 rounded-bl-2xl border-b-4 border-l-4 border-white"></span>
                        <span class="absolute bottom-0 right-0 size-10 rounded-br-2xl border-b-4 border-r-4 border-white"></span>
                        <span class="scan-line absolute inset-x-3 h-0.5 rounded-full bg-brand-400 shadow-[0_0_12px_2px] shadow-brand-400"></span>
                    </div>
                    <button x-show="camera" x-cloak @click="stopCamera()" class="btn btn-sm absolute right-3 top-3 bg-white/90 text-stone-800 hover:bg-white"><?= icon('camera-off') ?> Matikan</button>
                </div>
                <div class="p-4">
                    <form class="flex gap-2" @submit.prevent="check(code)">
                        <label class="sr-only" for="code">Kode tiket</label>
                        <input id="code" x-model="code" class="input font-mono uppercase placeholder:font-sans placeholder:normal-case" placeholder="Ketik kode tiket (ETK-XXXX-XXXX)" autocomplete="off">
                        <button class="btn btn-dark" :disabled="busy">Cek</button>
                    </form>
                    <p class="mt-2 text-xs text-stone-500">Bisa juga memakai pemindai barcode USB: arahkan kursor ke kolom ini lalu pindai.</p>
                </div>
            </div>

            <!-- Hasil -->
            <div class="card flex flex-col overflow-hidden" aria-live="assertive">
                <template x-if="!result">
                    <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                        <span class="flex size-16 items-center justify-center rounded-2xl bg-stone-100 text-stone-400"><?= icon('scan-qr-code', 'size-8') ?></span>
                        <p class="mt-4 font-semibold" x-text="busy ? 'Memeriksa…' : 'Siap memindai'"></p>
                        <p class="mt-1 text-sm text-stone-500">Arahkan QR Code peserta ke kamera. Hasil validasi muncul di sini.</p>
                    </div>
                </template>
                <template x-if="result">
                    <div class="flex flex-1 flex-col">
                        <div class="flex flex-col items-center p-6 text-center text-white"
                             :class="{ 'bg-emerald-600': result.type === 'success', 'bg-amber-500': result.type === 'used', 'bg-rose-600': result.type === 'invalid' }">
                            <span class="flex size-14 items-center justify-center rounded-full bg-white/20">
                                <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path x-show="result.type === 'success'" d="M20 6 9 17l-5-5"/>
                                    <path x-show="result.type === 'used'" d="M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                    <path x-show="result.type === 'invalid'" d="M18 6 6 18M6 6l12 12"/>
                                </svg>
                            </span>
                            <p class="mt-3 text-xl font-bold" x-text="result.title"></p>
                            <p class="text-sm text-white/85" x-text="result.desc"></p>
                        </div>
                        <dl class="grid flex-1 grid-cols-2 content-start gap-4 p-5 text-sm" x-show="result.name !== '—'">
                            <div class="col-span-2"><dt class="text-xs text-stone-500">Nama peserta</dt><dd class="text-lg font-semibold" x-text="result.name"></dd></div>
                            <div><dt class="text-xs text-stone-500">Kode tiket</dt><dd class="font-mono font-semibold" x-text="result.code"></dd></div>
                            <div><dt class="text-xs text-stone-500">Kategori</dt><dd class="font-semibold" x-text="result.tier"></dd></div>
                            <div><dt class="text-xs text-stone-500" x-text="result.type === 'used' ? 'Sudah digunakan pada' : 'Waktu'"></dt><dd class="font-semibold" x-text="result.time"></dd></div>
                        </dl>
                        <div class="border-t border-stone-100 p-4"><button class="btn btn-outline w-full" @click="reset()"><?= icon('scan-line') ?> Pindai berikutnya</button></div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <div class="card self-start">
        <div class="card-header"><h2 class="card-title">Riwayat check-in</h2><span class="badge badge-gray">Terbaru</span></div>
        <ul class="divide-y divide-stone-100">
            <template x-for="h in history" :key="h.id">
                <li class="flex items-center gap-3 bg-brand-50/40 px-5 py-3">
                    <!-- Tampilan sama dengan riwayat dari server (_checkin_list.php) -->
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full" :class="{ 'bg-emerald-100 text-emerald-600': h.type === 'success', 'bg-amber-100 text-amber-600': h.type === 'used', 'bg-rose-100 text-rose-600': h.type === 'invalid' }">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path x-show="h.type === 'success'" d="M20 6 9 17l-5-5"/>
                            <path x-show="h.type === 'used'" d="m17 2 4 4-4 4M3 11v-1a4 4 0 0 1 4-4h14M7 22l-4-4 4-4m14-1v1a4 4 0 0 1-4 4H3"/>
                            <path x-show="h.type === 'invalid'" d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium" x-text="h.name"></p><p class="font-mono text-xs text-stone-500" x-text="h.tier && h.tier !== '—' ? h.code + ' · ' + h.tier : h.code"></p></div>
                    <span class="badge hidden sm:inline-flex" :class="{ 'badge-green': h.type === 'success', 'badge-amber': h.type === 'used', 'badge-red': h.type === 'invalid' }" x-text="{ success: 'Berhasil', used: 'Sudah digunakan', invalid: 'Tidak valid' }[h.type]"></span>
                    <span class="font-mono text-xs tabular-nums text-stone-500" x-text="h.time"></span>
                </li>
            </template>
        </ul>
        <?= view('admin/_checkin_list', ['checkins' => $checkins]) ?>
        <?php if (! $checkins): ?><p class="px-5 py-6 text-center text-sm text-stone-500" x-show="!history.length">Belum ada pemindaian.</p><?php endif ?>
    </div>
</div>
<?php endif ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/jsQR.js') ?>"></script>
<script>
function scanner(eventId, initialStats) {
    return {
        camera: false, code: '', result: null, history: [], stats: initialStats, busy: false, stream: null, last: '', lastAt: 0,
        async startCamera() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play();
                this.camera = true;
                requestAnimationFrame(() => this.tick());
            } catch (e) { toast('Kamera tidak dapat diakses. Gunakan input kode tiket.', 'error'); }
        },
        stopCamera() {
            this.stream?.getTracks().forEach((t) => t.stop());
            this.camera = false;
        },
        tick() {
            if (!this.camera) return;
            const v = this.$refs.video, c = this.$refs.canvas;
            if (v.readyState === v.HAVE_ENOUGH_DATA && !this.busy && !this.result) {
                c.width = v.videoWidth; c.height = v.videoHeight;
                const ctx = c.getContext('2d', { willReadFrequently: true });
                ctx.drawImage(v, 0, 0, c.width, c.height);
                const qr = jsQR(ctx.getImageData(0, 0, c.width, c.height).data, c.width, c.height, { inversionAttempts: 'dontInvert' });
                // Abaikan kode yang sama dalam 3 detik supaya tidak terkirim berulang
                if (qr && qr.data && !(qr.data === this.last && Date.now() - this.lastAt < 3000)) {
                    this.last = qr.data; this.lastAt = Date.now();
                    this.check(qr.data);
                }
            }
            requestAnimationFrame(() => this.tick());
        },
        async check(code) {
            code = (code || '').trim();
            if (!code || this.busy) return;
            this.busy = true;
            try {
                const body = new URLSearchParams({ code, event_id: eventId, '<?= csrf_token() ?>': '<?= csrf_hash() ?>' });
                const res = await fetch('<?= url_to('admin.checkin.scan') ?>', { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) throw new Error(res.status);
                const data = await res.json();
                this.result = data.result;
                this.stats = data.stats;
                this.history.unshift({ id: Date.now(), type: data.result.type, name: data.result.name, code: data.result.code !== '—' ? data.result.code : code.slice(0, 18), tier: data.result.tier || '', time: new Date().toLocaleTimeString('en-GB', { hour12: false }) });
                navigator.vibrate?.(data.result.type === 'success' ? 80 : [60, 60, 60]);
                this.code = '';
            } catch (e) {
                toast('Gagal menghubungi server. Coba lagi.', 'error');
            } finally {
                this.busy = false;
            }
        },
        reset() { this.result = null; this.code = ''; },
    };
}
</script>
<?= $this->endSection() ?>
