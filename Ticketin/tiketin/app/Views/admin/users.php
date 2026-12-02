<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php ob_start(); ?>
    <button class="btn btn-primary" @click="$dispatch('user-form')"><?= icon('user-plus') ?> Tambah Pengguna</button>
<?php $actions = ob_get_clean(); ?>
<div x-data>
<?= view('admin/_header', ['title' => 'Pengguna', 'subtitle' => 'Kelola akun, role, status aktif, dan penugasan petugas.', 'actions' => $actions]) ?>
</div>

<div class="mb-4 grid gap-3 sm:grid-cols-4">
    <?php foreach ($roles as $k => $r): ?>
        <a href="?role=<?= $k ?>" class="card flex items-center justify-between p-4 transition hover:border-stone-300 <?= $f['role'] === $k ? 'ring-2 ring-brand-500/40' : '' ?>"><span class="badge <?= $r['badge'] ?>"><?= $r['label'] ?></span><span class="text-xl font-bold tabular-nums"><?= (int) ($counts[$k] ?? 0) ?></span></a>
    <?php endforeach ?>
</div>

<div class="card overflow-hidden">
    <?= view('admin/_table_toolbar', [
        'placeholder' => 'Cari nama atau email…',
        'q'           => $f['q'],
        'filters'     => [
            'role'   => ['label' => 'Role', 'options' => array_map(static fn ($r) => $r['label'], $roles), 'value' => $f['role']],
            'status' => ['label' => 'Status', 'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'], 'value' => $f['status']],
        ],
    ]) ?>
    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Pengguna</th><th>Role</th><th>No. HP</th><th>Terdaftar</th><th>Login terakhir</th><th>Aktif</th><th class="w-0"><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $self = $u['id'] === auth_id(); ?>
                <tr>
                    <td><div class="flex items-center gap-3"><?= avatar($u['name']) ?><div><p class="font-semibold text-stone-900"><?= esc($u['name']) ?><?= $self ? ' <span class="text-xs font-normal text-stone-400">(kamu)</span>' : '' ?></p><p class="text-xs text-stone-500"><?= esc($u['email']) ?></p></div></div></td>
                    <td><span class="badge <?= $roles[$u['role']]['badge'] ?>"><?= $roles[$u['role']]['label'] ?></span>
                        <?php if ($u['role'] === 'officer'): ?><p class="mt-1 text-xs text-stone-500"><?= count($u['events']) ?> acara ditugaskan</p><?php endif ?></td>
                    <td class="whitespace-nowrap tabular-nums"><?= esc($u['phone']) ?: '—' ?></td>
                    <td class="whitespace-nowrap"><?= tgl($u['joined']) ?></td>
                    <td class="whitespace-nowrap text-stone-500"><?= $u['last'] ?></td>
                    <td>
                        <form method="post" action="<?= url_to('admin.users.toggle', $u['id']) ?>">
                            <?= csrf_field() ?>
                            <button role="switch" aria-checked="<?= $u['status'] === 'active' ? 'true' : 'false' ?>" aria-label="Status akun <?= esc($u['name']) ?>" <?= $self ? 'disabled' : '' ?>
                                    class="relative h-5 w-9 rounded-full transition disabled:opacity-40 <?= $u['status'] === 'active' ? 'bg-emerald-500' : 'bg-stone-300' ?>">
                                <span class="absolute left-0.5 top-0.5 size-4 rounded-full bg-white shadow transition <?= $u['status'] === 'active' ? 'translate-x-4' : '' ?>"></span>
                            </button>
                        </form>
                    </td>
                    <td class="whitespace-nowrap">
                        <button class="btn btn-ghost btn-sm btn-icon" aria-label="Edit <?= esc($u['name']) ?>" x-data @click="$dispatch('user-form', <?= esc(json_encode($u), 'attr') ?>)"><?= icon('pencil') ?></button>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if (! $users): ?><tr><td colspan="7" class="py-12 text-center text-stone-500">Tidak ada pengguna yang cocok.</td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <?= view('admin/_pagination') ?>
</div>

<!-- Modal form pengguna -->
<div x-data="{ o: false, u: {}, role: 'customer' }" @user-form.window="u = $event.detail || {}; role = u.role || 'customer'; o = true" @keydown.escape.window="o = false">
    <div x-cloak x-show="o" class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div x-show="o" x-transition.opacity class="absolute inset-0 bg-stone-950/40" @click="o = false"></div>
        <form x-show="o" x-transition.scale.95 class="relative flex max-h-[90vh] w-full max-w-lg flex-col rounded-2xl bg-white shadow-lift" method="post" action="<?= url_to('admin.users.save') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" :value="u.id || ''">
            <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                <h2 class="text-lg font-semibold" x-text="u.id ? 'Edit pengguna' : 'Tambah pengguna'"></h2>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" @click="o = false" aria-label="Tutup"><?= icon('x') ?></button>
            </div>
            <div class="grid gap-4 overflow-y-auto p-6 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label" for="u-name">Nama</label><input id="u-name" name="name" class="input" :value="u.name ?? ''" required minlength="3"></div>
                <div><label class="label" for="u-email">Email</label><input id="u-email" name="email" type="email" class="input" :value="u.email ?? ''" required></div>
                <div><label class="label" for="u-phone">No. HP</label><input id="u-phone" name="phone" class="input" :value="u.phone ?? ''"></div>
                <div><label class="label" for="u-role">Role</label>
                    <select id="u-role" name="role" class="input" x-model="role">
                        <?php foreach ($roles as $k => $r): ?><option value="<?= $k ?>"><?= $r['label'] ?></option><?php endforeach ?>
                    </select></div>
                <div><label class="label" for="u-pass">Password</label><input id="u-pass" name="password" type="password" class="input" autocomplete="new-password" minlength="8" :required="!u.id" :placeholder="u.id ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'"></div>
                <fieldset class="sm:col-span-2" x-show="role === 'officer'">
                    <legend class="label">Acara yang ditugaskan</legend>
                    <div class="max-h-40 space-y-2 overflow-y-auto rounded-lg border border-stone-200 p-3">
                        <?php foreach ($events as $e): ?>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="events[]" value="<?= $e['id'] ?>" class="checkbox" :checked="(u.events || []).includes(<?= $e['id'] ?>)"> <?= esc($e['name']) ?></label>
                        <?php endforeach ?>
                    </div>
                </fieldset>
                <p class="hint sm:col-span-2" x-show="role === 'organizer'">Organizer hanya dapat mengelola acara miliknya.</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 px-6 py-4">
                <button type="button" class="btn btn-outline" @click="o = false">Batal</button>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
