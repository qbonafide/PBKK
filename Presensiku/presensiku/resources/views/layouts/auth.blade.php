<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.kepala')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="pk-auth" id="konten">
        {{ $slot }}
    </main>
    <x-toast />
</body>
</html>
