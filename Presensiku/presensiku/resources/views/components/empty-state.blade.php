@props(['pesan', 'ikon' => 'inbox'])
<div {{ $attributes->class(['pk-kosong']) }}>
    <i class="bi bi-{{ $ikon }}" aria-hidden="true"></i>
    <p>{{ $pesan }}</p>
    {{ $slot }}
</div>
