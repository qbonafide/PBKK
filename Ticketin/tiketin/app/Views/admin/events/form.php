<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$e      = $ev ?? null;
$isEdit = $e !== null;
$errors = session('errors') ?? [];
$val    = static fn (string $k, $default = '') => old($k) ?? $default;
$err    = static fn (string $k) => isset($errors[$k]) ? '<p class="mt-1.5 text-xs text-rose-600">' . esc($errors[$k]) . '</p>' : '';
$bad    = static fn (string $k) => isset($errors[$k]) ? '!border-rose-400' : '';
ob_start(); ?>
    <?php if ($isEdit && $e['status'] === 'published'): ?><a href="<?= url_to('events.show', $e['slug']) ?>" target="_blank" class="btn btn-outline"><?= icon('eye') ?> Lihat halaman</a><?php endif ?>
<?php $actions = ob_get_clean(); ?>
<?= view('admin/_header', ['title' => $isEdit ? 'Edit Acara' : 'Buat Acara Baru', 'crumbs' => ['Acara' => url_to('admin.events')], 'actions' => $actions]) ?>

<?php if ($isEdit): ?>
    <div class="mb-6 flex gap-6 border-b border-stone-200 text-sm font-semibold">
        <a class="-mb-px border-b-2 border-brand-600 pb-3 text-stone-900" aria-current="page">Informasi Acara</a>
        <a href="<?= url_to('admin.events.tickets', $e['id']) ?>" class="-mb-px border-b-2 border-transparent pb-3 text-stone-500 hover:text-stone-800">Kategori Tiket <span class="ml-1 rounded-full bg-stone-100 px-1.5 text-xs"><?= count($e['tiers']) ?></span></a>
    </div>
<?php endif ?>

<?php if ($errors): ?>
    <div class="mb-6 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700" role="alert">
        <?= icon('circle-alert', 'size-4 mt-0.5 shrink-0') ?> <span>Periksa kembali isian yang ditandai merah.</span>
    </div>
<?php endif ?>

<form class="grid gap-6 xl:grid-cols-[1fr_340px]" method="post" enctype="multipart/form-data"
      action="<?= $isEdit ? url_to('admin.events.update', $e['id']) : url_to('admin.events.create') ?>"
      x-data="{ name: <?= esc(json_encode($val('event_name', $e['name'] ?? '')), 'attr') ?>, preview: <?= esc(json_encode($e && $e['image'] ? unsplash($e['image'], 900) : ''), 'attr') ?>, status: '<?= esc($val('status', $e['status'] ?? 'draft'), 'js') ?>', drag: false, removed: false, busy: false,
                get slug() { return this.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '') } }"
      @submit="busy = true">
    <?= csrf_field() ?>
    <div class="space-y-6">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Informasi dasar</h2></div>
            <div class="card-body space-y-4">
                <div>
                    <label class="label" for="ev-name">Nama acara <span class="text-rose-500">*</span></label>
                    <input id="ev-name" name="event_name" class="input <?= $bad('event_name') ?>" x-model="name" placeholder="Contoh: Festival Musik Akhir Tahun" required minlength="5" maxlength="160">
                    <?= $err('event_name') ?>
                    <p class="hint">URL: <?= esc(preg_replace('#^https?://#', '', base_url('events/'))) ?><span class="font-mono text-stone-700" x-text="slug || 'nama-acara'"></span></p>
                </div>
                <div>
                    <label class="label" for="ev-tagline">Tagline</label>
                    <input id="ev-tagline" name="tagline" class="input" value="<?= esc($val('tagline', $e['tagline'] ?? '')) ?>" maxlength="200" placeholder="Satu kalimat singkat yang menjual">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="ev-cat">Kategori <span class="text-rose-500">*</span></label>
                        <select id="ev-cat" name="category_id" class="input <?= $bad('category_id') ?>" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string) $val('category_id', $e['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
                        </select>
                        <?= $err('category_id') ?>
                    </div>
                    <div>
                        <label class="label" for="ev-org">Penyelenggara</label>
                        <?php if ($organizers): ?>
                            <select id="ev-org" name="organizer_id" class="input">
                                <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) $val('organizer_id', $e['organizer_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option><?php endforeach ?>
                            </select>
                        <?php else: ?>
                            <input id="ev-org" class="input" value="<?= esc($e['organizer'] ?? auth_user()['name']) ?>" disabled>
                        <?php endif ?>
                    </div>
                </div>
                <div>
                    <label class="label" for="ev-desc">Deskripsi <span class="text-rose-500">*</span></label>
                    <textarea id="ev-desc" name="description" rows="7" class="input <?= $bad('description') ?>" required minlength="20" placeholder="Ceritakan tentang acara, penampil, dan apa yang didapat peserta…"><?= esc($val('description', $e['description'] ?? '')) ?></textarea>
                    <?= $err('description') ?>
                    <p class="hint">Pisahkan paragraf dengan baris kosong.</p>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Jadwal &amp; lokasi</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <div><label class="label" for="ev-date">Tanggal <span class="text-rose-500">*</span></label><input id="ev-date" name="event_date" type="date" class="input <?= $bad('event_date') ?>" value="<?= esc($val('event_date', $e['date'] ?? '')) ?>" required><?= $err('event_date') ?></div>
                <div><label class="label" for="ev-start">Jam mulai <span class="text-rose-500">*</span></label><input id="ev-start" name="start_time" type="time" class="input <?= $bad('start_time') ?>" value="<?= esc($val('start_time', $e['start'] ?? '')) ?>" required><?= $err('start_time') ?></div>
                <div><label class="label" for="ev-end">Jam selesai</label><input id="ev-end" name="end_time" type="time" class="input" value="<?= esc($val('end_time', $e['end'] ?? '')) ?>"></div>
                <div class="sm:col-span-2"><label class="label" for="ev-venue">Nama venue <span class="text-rose-500">*</span></label><input id="ev-venue" name="venue" class="input <?= $bad('venue') ?>" value="<?= esc($val('venue', $e['venue'] ?? '')) ?>" placeholder="Contoh: Jakarta Convention Center" required><?= $err('venue') ?></div>
                <div><label class="label" for="ev-city">Kota <span class="text-rose-500">*</span></label><input id="ev-city" name="city" class="input <?= $bad('city') ?>" value="<?= esc($val('city', $e['city'] ?? '')) ?>" required><?= $err('city') ?></div>
                <div class="sm:col-span-3"><label class="label" for="ev-addr">Alamat lengkap</label><textarea id="ev-addr" name="address" rows="2" class="input"><?= esc($val('address', $e['address'] ?? '')) ?></textarea></div>
            </div>
        </section>
    </div>

    <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
        <section class="card">
            <div class="card-header"><h2 class="card-title">Poster</h2></div>
            <div class="card-body">
                <label class="relative flex aspect-video cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed text-center transition <?= $bad('poster') ?>"
                       :class="drag ? 'border-brand-500 bg-brand-50' : 'border-stone-300 bg-stone-50 hover:border-stone-400'"
                       @dragover.prevent="drag = true" @dragleave="drag = false"
                       @drop.prevent="drag = false; const f = $event.dataTransfer.files[0]; if (f) { $refs.file.files = $event.dataTransfer.files; preview = URL.createObjectURL(f); removed = false }">
                    <input x-ref="file" type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); removed = false }">
                    <template x-if="preview"><img :src="preview" alt="Pratinjau poster" class="absolute inset-0 size-full object-cover"></template>
                    <div x-show="!preview" class="p-4">
                        <span class="mx-auto flex size-10 items-center justify-center rounded-full bg-white text-stone-500 shadow-sm"><?= icon('image-up', 'size-5') ?></span>
                        <p class="mt-2 text-sm font-medium">Klik atau seret gambar ke sini</p>
                        <p class="text-xs text-stone-500">JPG, PNG, WEBP · maks. 2 MB · rasio 16:9</p>
                    </div>
                </label>
                <?= $err('poster') ?>
                <input type="hidden" name="remove_poster" :value="removed ? 1 : ''">
                <button type="button" x-show="preview" @click="preview = ''; removed = true; $refs.file.value = ''" class="btn btn-ghost btn-sm mt-2 w-full text-rose-600"><?= icon('trash-2') ?> Hapus poster</button>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="card-title">Publikasi</h2></div>
            <div class="card-body space-y-2">
                <?php
                $opts = ['draft' => ['Draf', 'Hanya terlihat oleh pengelola.']];
                if (auth_role() === 'organizer' && setting('require_approval') === '1' && ($e['status'] ?? '') !== 'published') {
                    $opts['review'] = ['Kirim untuk review', 'Admin akan memeriksa sebelum dipublikasikan.'];
                } else {
                    $opts['published'] = ['Publikasikan', 'Tampil di halaman publik & tiket bisa dibeli.'];
                    if (($e['status'] ?? '') === 'review') {
                        $opts['review'] = ['Menunggu review', 'Belum tampil di halaman publik.'];
                    }
                }
                $opts['archived'] = ['Arsipkan', 'Disembunyikan, data tetap tersimpan.'];
                foreach ($opts as $k => [$l, $d]): ?>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition" :class="status === '<?= $k ?>' ? 'border-brand-500 bg-brand-50/50' : 'border-stone-200 hover:border-stone-300'">
                        <input type="radio" name="status" value="<?= $k ?>" x-model="status" class="checkbox mt-0.5">
                        <span><span class="block text-sm font-semibold"><?= $l ?></span><span class="text-xs text-stone-500"><?= $d ?></span></span>
                    </label>
                <?php endforeach ?>
                <?php if (auth_role() === 'admin'): ?>
                    <label class="mt-2 flex items-center gap-2.5 pt-2 text-sm text-stone-700"><input type="checkbox" name="is_featured" value="1" class="checkbox" <?= $val('is_featured', ($e['featured'] ?? false) ? '1' : '') ? 'checked' : '' ?>> Tampilkan di "Acara populer" beranda</label>
                <?php endif ?>
            </div>
            <div class="flex gap-2 border-t border-stone-100 p-4">
                <a href="<?= url_to('admin.events') ?>" class="btn btn-outline flex-1">Batal</a>
                <button class="btn btn-primary flex-1" :disabled="busy"><?= icon('save') ?> <span x-text="busy ? 'Menyimpan…' : '<?= $isEdit ? 'Simpan' : 'Buat acara' ?>'"><?= $isEdit ? 'Simpan' : 'Buat acara' ?></span></button>
            </div>
        </section>
    </div>
</form>

<?= $this->endSection() ?>
