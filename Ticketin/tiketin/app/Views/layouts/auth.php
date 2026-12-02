<!doctype html>
<html lang="id">
<head>
    <?= $this->include('partials/head') ?>
</head>
<body class="bg-white">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="flex flex-col px-6 py-8 sm:px-12">
        <?= $this->include('partials/logo') ?>
        <main class="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-10">
            <?= $this->renderSection('content') ?>
        </main>
        <p class="text-center text-xs text-stone-400">&copy; <?= date('Y') ?> Tiketin</p>
    </div>

    <aside class="relative hidden overflow-hidden bg-stone-950 lg:block" aria-hidden="true">
        <img src="<?= unsplash('1501281668745-f7f57925c3b4', 1400) ?>" alt="" class="absolute inset-0 size-full object-cover opacity-60">
        <div class="absolute inset-0 bg-gradient-to-t from-stone-950 via-stone-950/40 to-stone-950/10"></div>
        <div class="absolute inset-x-12 bottom-12 text-white">
            <div class="mb-8 flex w-80 overflow-hidden rounded-2xl bg-white/10 ring-1 ring-white/20 backdrop-blur-md">
                <div class="flex-1 p-4">
                    <p class="text-[10px] uppercase tracking-widest text-white/60">E-Ticket · Regular</p>
                    <p class="mt-1 text-sm font-semibold">Tech Summit Indonesia 2027</p>
                    <p class="mt-3 text-xs text-white/60">Sab, 23 Jan 2027 · 08:00</p>
                </div>
                <div class="flex items-center border-l border-dashed border-white/30 p-3"><?= icon('qr-code', 'size-12 text-white') ?></div>
            </div>
            <p class="max-w-md text-3xl font-bold leading-tight tracking-tight">“Pesan tiket seminar cuma 2 menit, masuk venue tinggal scan.”</p>
            <p class="mt-4 text-sm text-white/70">Ribuan peserta sudah memakai Tiketin untuk konser, seminar, dan festival.</p>
        </div>
    </aside>
</div>
<?= $this->include('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
