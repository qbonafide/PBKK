<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<!-- ============ HERO ============ -->
<section class="relative -mt-16 overflow-hidden pt-16">
    <div class="bg-grid pointer-events-none absolute inset-0"></div>
    <div class="pointer-events-none absolute -top-40 left-1/2 h-[480px] w-[900px] -translate-x-1/2 rounded-full bg-sand-200/40 blur-3xl"></div>

    <div class="container-page relative grid items-center gap-12 pb-16 pt-12 lg:grid-cols-[1.05fr_1fr] lg:pb-24 lg:pt-20">
        <div>
            <a href="<?= url_to('events.show', $featured[0]['slug']) ?>" class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white py-1 pl-1 pr-3 text-xs font-medium text-stone-600 shadow-xs transition hover:border-stone-300">
                <span class="rounded-full bg-stone-900 px-2 py-0.5 text-sand-200">Baru</span>
                <?= esc($featured[0]['name']) ?> sudah dibuka
                <?= icon('chevron-right', 'size-3.5') ?>
            </a>
            <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] tracking-tight text-stone-900 sm:text-5xl lg:text-6xl">
                Temukan acara seru,<br>
                <span class="text-brand-600">amankan tiketnya</span> sekarang.
            </h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-stone-600">Konser, seminar, festival, hingga kegiatan komunitas. Pesan dalam hitungan menit, bayar dengan metode favoritmu, dan masuk cukup dengan QR Code.</p>

            <form action="<?= url_to('events.index') ?>" method="get" class="mt-8 flex flex-col gap-2 rounded-2xl border border-stone-200 bg-white p-2 shadow-lift sm:flex-row" role="search">
                <label class="input-icon flex-1">
                    <span class="sr-only">Cari acara</span>
                    <?= icon('search') ?>
                    <input type="search" name="q" class="input h-12 border-0 shadow-none focus:ring-0" placeholder="Cari konser, seminar, workshop…">
                </label>
                <div class="hidden w-px bg-stone-200 sm:block"></div>
                <label class="input-icon sm:w-44">
                    <span class="sr-only">Kota</span>
                    <?= icon('map-pin') ?>
                    <select name="kota" class="input h-12 border-0 shadow-none focus:ring-0">
                        <option value="">Semua kota</option>
                        <?php foreach (['Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta', 'Semarang', 'Malang'] as $c): ?>
                            <option><?= $c ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <button class="btn btn-primary btn-lg"><?= icon('search') ?> Cari</button>
            </form>

            <div class="mt-5 flex flex-wrap items-center gap-2 text-sm text-stone-500">
                <span>Populer:</span>
                <?php foreach (['Konser', 'Workshop', 'Festival', 'Fun Run'] as $p): ?>
                    <a href="<?= url_to('events.index') ?>?q=<?= urlencode($p) ?>" class="rounded-full bg-stone-100 px-3 py-1 font-medium text-stone-700 transition hover:bg-stone-200"><?= $p ?></a>
                <?php endforeach ?>
            </div>
        </div>

        <!-- Visual: tumpukan kartu acara + tiket -->
        <div class="relative mx-auto hidden h-[480px] w-full max-w-lg lg:block" aria-hidden="true">
            <div class="absolute right-0 top-0 w-72 rotate-3 overflow-hidden rounded-2xl border border-white bg-white shadow-lift">
                <img src="<?= unsplash($featured[1]['image'], 600, 400) ?>" alt="" class="aspect-[3/2] w-full object-cover">
                <div class="p-4">
                    <p class="text-xs font-medium text-brand-600"><?= esc($featured[1]['category_name']) ?></p>
                    <p class="font-semibold"><?= esc($featured[1]['name']) ?></p>
                </div>
            </div>
            <div class="absolute left-0 top-16 w-80 -rotate-2 overflow-hidden rounded-2xl border border-white bg-white shadow-lift">
                <img src="<?= unsplash($featured[0]['image'], 700, 440) ?>" alt="" class="aspect-[16/10] w-full object-cover">
                <div class="p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-brand-600"><?= esc($featured[0]['category_name']) ?></p>
                        <span class="badge bg-stone-900 text-sand-200 ring-0"><?= icon('flame') ?> Hampir habis</span>
                    </div>
                    <p class="mt-1 font-semibold"><?= esc($featured[0]['name']) ?></p>
                    <p class="mt-1 text-sm text-stone-500"><?= tgl($featured[0]['date']) ?> · <?= esc($featured[0]['city']) ?></p>
                </div>
            </div>
            <!-- Tiket mini -->
            <div class="absolute bottom-6 right-6 flex w-72 rotate-[-4deg] overflow-hidden rounded-2xl bg-stone-900 text-white shadow-lift">
                <div class="flex-1 p-4">
                    <p class="text-[10px] uppercase tracking-widest text-stone-400">E-Ticket · VIP</p>
                    <p class="mt-1 text-sm font-semibold leading-snug">Senandung Senja Festival</p>
                    <p class="mt-3 font-mono text-[11px] text-stone-400">ETK-8F3A-21C7</p>
                </div>
                <div class="flex items-center border-l border-dashed border-stone-700 bg-white p-3">
                    <div class="size-16 text-stone-900" data-qr="TIKETIN-DEMO-HERO"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ KATEGORI ============ -->
<section class="container-page" aria-labelledby="kategori-title">
    <div class="flex items-end justify-between gap-4">
        <h2 id="kategori-title" class="text-xl font-bold tracking-tight">Jelajahi berdasarkan kategori</h2>
    </div>
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <?php foreach ($categories as $c): ?>
            <a href="<?= url_to('events.index') ?>?kategori=<?= $c['slug'] ?>" class="group card spotlight flex items-center gap-3 p-4 transition hover:-translate-y-0.5 hover:shadow-lift">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl <?= $c['tint'] ?>"><?= icon($c['icon'], 'size-5') ?></span>
                <span>
                    <span class="block text-sm font-semibold leading-tight"><?= esc($c['name']) ?></span>
                    <span class="text-xs text-stone-500"><?= $c['events'] ?> acara</span>
                </span>
            </a>
        <?php endforeach ?>
    </div>
</section>

<!-- ============ POPULER (bento) ============ -->
<section class="container-page mt-20" aria-labelledby="populer-title">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Sedang ramai</p>
            <h2 id="populer-title" class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Acara populer minggu ini</h2>
        </div>
        <a href="<?= url_to('events.index') ?>" class="btn btn-outline hidden sm:inline-flex">Lihat semua <?= icon('arrow-right') ?></a>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-3 lg:grid-rows-2">
        <?php foreach ($featured as $i => $ev): ?>
            <a href="<?= url_to('events.show', $ev['slug']) ?>"
               class="group relative isolate flex min-h-64 flex-col justify-end overflow-hidden rounded-2xl p-5 text-white <?= $i === 0 ? 'lg:col-span-2 lg:row-span-2 lg:min-h-[460px] lg:p-8' : '' ?>">
                <img src="<?= unsplash($ev['image'], $i === 0 ? 1200 : 700) ?>" alt="<?= esc($ev['name']) ?>" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover transition duration-700 group-hover:scale-105">
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-stone-950/90 via-stone-950/40 to-transparent"></div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge bg-white/15 text-white ring-white/25 backdrop-blur"><?= esc($ev['category_name']) ?></span>
                    <span class="badge bg-white/15 text-white ring-white/25 backdrop-blur"><?= icon('calendar') ?> <?= tgl($ev['date']) ?></span>
                </div>
                <h3 class="mt-3 font-bold leading-tight <?= $i === 0 ? 'text-2xl sm:text-4xl' : 'text-lg' ?>"><?= esc($ev['name']) ?></h3>
                <?php if ($i === 0): ?>
                    <p class="mt-2 max-w-lg text-white/80"><?= esc($ev['tagline']) ?></p>
                <?php endif ?>
                <div class="mt-4 flex items-center justify-between gap-4">
                    <p class="flex items-center gap-1.5 text-sm text-white/80"><?= icon('map-pin', 'size-4') ?> <?= esc($ev['city']) ?></p>
                    <span class="rounded-full bg-white px-3 py-1.5 text-sm font-semibold text-stone-900">Mulai <?= rupiah($ev['min_price']) ?></span>
                </div>
            </a>
        <?php endforeach ?>
    </div>
</section>

<!-- ============ TERDEKAT ============ -->
<section class="container-page mt-20" aria-labelledby="terbaru-title">
    <div class="flex items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Jangan sampai terlewat</p>
            <h2 id="terbaru-title" class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Acara terdekat</h2>
        </div>
        <a href="<?= url_to('events.index') ?>" class="btn btn-ghost">Lihat semua <?= icon('arrow-right') ?></a>
    </div>
    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($upcoming as $ev): ?>
            <?= view('partials/event_card', ['ev' => $ev]) ?>
        <?php endforeach ?>
    </div>
</section>

<!-- ============ CARA PESAN ============ -->
<section id="cara-pesan" class="container-page mt-24 scroll-mt-24" aria-labelledby="cara-title">
    <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-soft sm:p-10">
        <div class="max-w-2xl">
            <p class="eyebrow">Cara pesan</p>
            <h2 id="cara-title" class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Dari pilih acara sampai masuk venue, cuma 4 langkah</h2>
        </div>
        <ol class="mt-10 grid gap-8 md:grid-cols-4">
            <?php foreach ([
                ['search', 'Pilih acara', 'Cari acara lewat kata kunci, kategori, atau kota.'],
                ['ticket', 'Pilih tiket', 'Tentukan kategori dan jumlah tiket. Stok terlihat langsung.'],
                ['wallet', 'Bayar', 'Virtual Account, QRIS, atau e-wallet. Batas waktu 15 menit.'],
                ['qr-code', 'Tunjukkan QR', 'E-ticket muncul otomatis. Petugas cukup memindai QR Code.'],
            ] as $n => [$ic, $t, $d]): ?>
                <li class="relative">
                    <?php if ($n < 3): ?><div class="absolute left-12 right-0 top-5 hidden h-px bg-stone-200 md:block"></div><?php endif ?>
                    <span class="relative flex size-10 items-center justify-center rounded-xl bg-stone-900 text-sand-200"><?= icon($ic, 'size-5') ?></span>
                    <p class="mt-4 text-xs font-semibold text-stone-400">Langkah <?= $n + 1 ?></p>
                    <h3 class="mt-0.5 font-semibold"><?= $t ?></h3>
                    <p class="mt-1 text-sm leading-relaxed text-stone-500"><?= $d ?></p>
                </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>

<!-- ============ ORGANIZER MARQUEE ============ -->
<section class="mt-20" aria-label="Penyelenggara di Tiketin">
    <p class="text-center text-sm font-medium text-stone-500">Dipercaya penyelenggara acara di berbagai kota</p>
    <div class="marquee mt-6 overflow-hidden">
        <div class="marquee-track flex w-max gap-12">
            <?php $orgs = ['Senja Kreatif', 'Komunitas Teknologi Nusantara', 'Desain Lokal Studio', 'Bandung Jazz Collective', 'Kolektif Ruang Antara', 'Rasa Nusantara', 'Malang Runners Club', 'Kolabora Academy']; ?>
            <?php foreach (array_merge($orgs, $orgs) as $o): ?>
                <span class="flex items-center gap-2 whitespace-nowrap text-lg font-bold text-stone-300"><?= icon('sparkle', 'size-4') ?><?= $o ?></span>
            <?php endforeach ?>
        </div>
    </div>
</section>

<!-- ============ FAQ ============ -->
<section id="faq" class="container-page mt-20 scroll-mt-24" aria-labelledby="faq-title">
    <div class="grid gap-10 lg:grid-cols-[1fr_1.6fr]">
        <div>
            <p class="eyebrow">FAQ</p>
            <h2 id="faq-title" class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Pertanyaan yang sering diajukan</h2>
            <p class="mt-3 text-stone-500">Belum menemukan jawabannya? Hubungi kami di <a href="mailto:bantuan@tiketin.id" class="font-medium text-brand-600 hover:underline">bantuan@tiketin.id</a>.</p>
        </div>
        <div x-data="{ open: 0 }" class="divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white">
            <?php foreach ([
                ['Berapa lama batas waktu pembayaran?', 'Setelah pesanan dibuat, kamu punya waktu 15 menit untuk membayar. Jika lewat, pesanan otomatis dibatalkan dan tiket dikembalikan ke stok.'],
                ['Di mana saya bisa melihat e-ticket?', 'E-ticket muncul di menu "Tiket Saya" segera setelah pembayaran terverifikasi, dan juga dikirim ke email. Kamu bisa mengunduhnya dalam format PDF.'],
                ['Apakah satu QR Code bisa dipakai beberapa orang?', 'Tidak. Setiap tiket memiliki QR Code unik untuk satu peserta dan hanya bisa dipindai satu kali saat check-in.'],
                ['Metode pembayaran apa saja yang tersedia?', 'Virtual Account (BCA, Mandiri, BNI, BRI), QRIS, dan e-wallet seperti GoPay, OVO, dan DANA.'],
            ] as $i => [$q, $a]): ?>
                <div>
                    <button @click="open = open === <?= $i ?> ? -1 : <?= $i ?>" class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left font-medium" :aria-expanded="open === <?= $i ?>">
                        <?= $q ?>
                        <span class="transition-transform duration-200" :class="open === <?= $i ?> && 'rotate-45'"><?= icon('plus', 'size-5 text-stone-400') ?></span>
                    </button>
                    <div x-show="open === <?= $i ?>" x-transition.opacity x-cloak class="px-5 pb-4 text-sm leading-relaxed text-stone-600"><?= $a ?></div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/qrcode.js') ?>"></script>
<?= $this->endSection() ?>
