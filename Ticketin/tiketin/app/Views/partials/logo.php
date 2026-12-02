<a href="<?= url_to('home') ?>" class="flex items-center gap-2 rounded-lg <?= $class ?? '' ?>" aria-label="Tiketin — beranda">
    <img src="<?= base_url('assets/img/favicon.svg') ?>" alt="" class="size-8">
    <span class="text-lg font-extrabold tracking-tight <?= ($light ?? false) ? 'text-white' : 'text-stone-900' ?>">tiketin<span class="text-brand-500">.</span></span>
</a>
