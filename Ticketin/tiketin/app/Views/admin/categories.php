<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/_header', ['title' => 'Kategori Acara', 'subtitle' => 'Kategori dipakai untuk filter dan navigasi di halaman publik.']) ?>

<div class="grid gap-6 lg:grid-cols-[1fr_360px]" x-data="{ edit: null, icon: 'tag' }">
    <div class="card overflow-hidden">
        <table class="table">
            <thead><tr><th>Kategori</th><th>Deskripsi</th><th class="text-right">Acara</th><th class="w-0"><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><div class="flex items-center gap-3"><span class="flex size-9 items-center justify-center rounded-lg <?= $c['tint'] ?>"><?= icon($c['icon'], 'size-4') ?></span><span class="font-semibold text-stone-900"><?= esc($c['name']) ?></span></div></td>
                    <td class="text-stone-500"><?= esc($c['description']) ?></td>
                    <td class="text-right tabular-nums"><?= $c['events'] ?></td>
                    <td class="whitespace-nowrap">
                        <button class="btn btn-ghost btn-sm btn-icon" aria-label="Edit <?= esc($c['name']) ?>" @click="edit = <?= esc(json_encode($c), 'attr') ?>; icon = edit.icon; $nextTick(() => $refs.name.focus())"><?= icon('pencil') ?></button>
                        <button class="btn btn-ghost btn-sm btn-icon text-rose-600 hover:bg-rose-50" aria-label="Hapus <?= esc($c['name']) ?>" <?= $c['events'] ? 'disabled title="Masih dipakai acara"' : '' ?>
                                @click="$dispatch('confirm', { title: 'Hapus kategori?', body: 'Kategori <?= esc($c['name'], 'js') ?> akan dihapus.', action: 'Hapus', url: '<?= url_to('admin.categories.delete', $c['id']) ?>', danger: true })"><?= icon('trash-2') ?></button>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <form class="card lg:sticky lg:top-24 lg:self-start" method="post" action="<?= url_to('admin.categories.save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" :value="edit?.id ?? ''">
        <div class="card-header"><h2 class="card-title" x-text="edit ? 'Edit kategori' : 'Tambah kategori'">Tambah kategori</h2>
            <button type="button" x-show="edit" x-cloak class="text-sm font-medium text-stone-500 hover:text-stone-900" @click="edit = null; icon = 'tag'">Batal</button></div>
        <div class="card-body space-y-4">
            <div><label class="label" for="c-name">Nama kategori</label><input id="c-name" x-ref="name" name="category_name" class="input" :value="edit?.name ?? ''" placeholder="Contoh: Olahraga" required maxlength="80"></div>
            <div><label class="label" for="c-desc">Deskripsi</label><textarea id="c-desc" name="description" rows="3" class="input" x-text="edit?.description ?? ''" maxlength="255"></textarea></div>
            <fieldset>
                <legend class="label">Ikon</legend>
                <div class="grid grid-cols-6 gap-2">
                    <?php foreach ($icons as $ic): ?>
                        <label class="flex aspect-square cursor-pointer items-center justify-center rounded-lg border transition" :class="icon === '<?= $ic ?>' ? 'border-brand-500 bg-brand-50 text-brand-600' : 'border-stone-200 text-stone-500 hover:border-stone-300'">
                            <input type="radio" name="icon" value="<?= $ic ?>" x-model="icon" class="sr-only"><?= icon($ic, 'size-4') ?><span class="sr-only"><?= $ic ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
            </fieldset>
        </div>
        <div class="border-t border-stone-100 p-4"><button class="btn btn-primary w-full" x-text="edit ? 'Simpan perubahan' : 'Tambah kategori'">Tambah kategori</button></div>
    </form>
</div>

<?= $this->endSection() ?>
