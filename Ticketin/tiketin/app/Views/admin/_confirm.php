<?php /* Dialog konfirmasi global. Buka dengan: $dispatch('confirm', { title, body, action, url, danger }) — mengirim POST ke `url`. */ ?>
<div x-data="{ o: false, d: {} }" @confirm.window="d = $event.detail; o = true" @keydown.escape.window="o = false">
    <div x-cloak x-show="o" class="fixed inset-0 z-[80] flex items-center justify-center p-4" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title">
        <div x-show="o" x-transition.opacity class="absolute inset-0 bg-stone-950/50" @click="o = false"></div>
        <form x-show="o" x-transition.scale.95 method="post" :action="d.url" class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-lift" x-data="{ busy: false }" @submit="busy = true">
            <?= csrf_field() ?>
            <span class="flex size-11 items-center justify-center rounded-full" :class="d.danger ? 'bg-rose-100 text-rose-600' : 'bg-brand-100 text-brand-600'">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
            </span>
            <h2 id="confirm-title" class="mt-4 text-lg font-semibold" x-text="d.title"></h2>
            <p class="mt-1 text-sm text-stone-600" x-text="d.body"></p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn btn-outline" @click="o = false">Batal</button>
                <button class="btn" :class="d.danger ? 'btn-danger' : 'btn-primary'" :disabled="busy" x-text="busy ? 'Memproses…' : (d.action || 'Lanjutkan')"></button>
            </div>
        </form>
    </div>
</div>
