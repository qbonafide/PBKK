@props(['label', 'waktu' => null, 'cetak' => false])
<div {{ $attributes->class(['pk-slot', 'pk-slot--terisi' => $waktu, 'pk-slot--cetak' => $waktu && $cetak]) }}>
    <span class="pk-slot__label">{{ $label }}</span>
    <time class="pk-slot__waktu" @if ($waktu) datetime="{{ $waktu->toIso8601String() }}" @endif>{{ \App\Support\Format::jam($waktu) }}</time>
</div>
