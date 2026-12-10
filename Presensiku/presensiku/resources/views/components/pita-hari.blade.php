<div {{ $attributes->class(['pita', 'pita--ringkas' => $ringkas]) }} role="img" aria-label="{{ $label }}">
    @if ($sumbu)
        <div class="pita__sumbu" aria-hidden="true">
            @foreach ($label_sumbu as $s)
                <span style="left: {{ $s['left'] }}%">{{ $s['jam'] }}</span>
            @endforeach
        </div>
    @endif
    <div class="pita__rel">
        @if ($jendela)
            <span class="pita__jendela" style="left: {{ $jendela['left'] }}%; width: {{ $jendela['width'] }}%"></span>
            @if ($pola)
                <span class="pita__pola" style="left: {{ $jendela['left'] }}%; width: {{ $jendela['width'] }}%"></span>
            @endif
        @endif
        @if ($kerja)
            <span class="pita__kerja {{ $kerja['kelas'] }}" style="left: {{ $kerja['left'] }}%; width: {{ $kerja['width'] }}%"></span>
        @endif
        @if ($sekarang !== null)
            <span class="pita__sekarang" style="left: {{ $sekarang }}%"></span>
        @endif
    </div>
</div>
