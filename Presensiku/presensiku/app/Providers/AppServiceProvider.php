<?php

namespace App\Providers;

use App\Models\HariLibur;
use App\Services\KalenderKerja;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(KalenderKerja::class);
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        Paginator::useBootstrapFive();

        // Layout di resources/views/layouts dipakai sebagai <x-layout::karyawan>, <x-layout::admin>, <x-layout::auth>.
        Blade::anonymousComponentPath(resource_path('views/layouts'), 'layout');

        // Cache hari libur di KalenderKerja harus dibuang saat tabelnya berubah.
        $lupakan = fn () => app(KalenderKerja::class)->lupakan();
        HariLibur::saved($lupakan);
        HariLibur::deleted($lupakan);
    }
}
