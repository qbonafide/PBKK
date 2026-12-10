@props(['status', 'titik' => false])
{{-- Badge selalu berisi kata, bukan hanya warna (DESIGN.md §7). --}}
@if ($titik)
    <span {{ $attributes->class(['pk-titik', 'pk-titik--'.$status->tone()]) }}>{{ $status->label() }}</span>
@else
    <span {{ $attributes->class(['pk-badge', 'pk-badge--'.$status->tone()]) }}>{{ $status->label() }}</span>
@endif
