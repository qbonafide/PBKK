{{-- Ringkasan error yang bisa difokus, link ke tiap field. Error inline tetap ditampilkan. --}}
@if ($errors->any())
    <div class="pk-ringkasan-error" role="alert" tabindex="-1" aria-labelledby="judul-error">
        <h2 id="judul-error">Periksa lagi isian berikut</h2>
        <ul>
            @foreach ($errors->messages() as $field => $pesan)
                <li><a href="#{{ str_replace('.', '_', $field) }}">{{ $pesan[0] }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
