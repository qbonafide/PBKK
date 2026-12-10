@php
    $pesan = $exception->getMessage();
    if ($pesan === '' || $pesan === 'This action is unauthorized.' || $pesan === 'Forbidden') {
        $pesan = 'Kamu tidak punya akses ke halaman atau data ini.';
    }
@endphp
@include('errors.layout', ['kode' => 403, 'judul' => 'Akses ditolak', 'pesan' => $pesan])
