<?php /* Toast global — dipanggil dengan window.toast('Pesan', 'success'|'error'|'info') */ ?>
<div x-data="toaster" @toast.window="push($event.detail)" class="pointer-events-none fixed inset-x-0 bottom-4 z-[100] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-4 sm:items-end" aria-live="polite">
    <template x-for="t in items" :key="t.id">
        <div x-show="t.show" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-2 opacity-0" x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-stone-200 bg-white p-4 shadow-lift">
            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full"
                  :class="{'bg-emerald-100 text-emerald-600': t.type==='success', 'bg-rose-100 text-rose-600': t.type==='error', 'bg-brand-100 text-brand-600': t.type==='info'}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="size-3"><path x-show="t.type==='success'" d="M20 6 9 17l-5-5"/><path x-show="t.type!=='success'" d="M12 8v4m0 4h.01"/></svg>
            </span>
            <p class="text-sm font-medium text-stone-800" x-text="t.message"></p>
        </div>
    </template>
</div>
<script src="<?= base_url('assets/vendor/lucide.min.js') ?>"></script>
<script>lucide.createIcons();</script>
<?php if (session('toast')): ?><script>setTimeout(() => toast(<?= json_encode(session('toast')) ?>), 300);</script><?php endif ?>
<?php if (session('error') && ! url_is('login') && ! url_is('register') && ! url_is('forgot-password') && ! url_is('reset-password*')): ?><script>setTimeout(() => toast(<?= json_encode(session('error')) ?>, 'error'), 300);</script><?php endif ?>
