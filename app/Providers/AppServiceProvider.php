<?php // This is the ONLY place you need the opening tag

namespace App\Providers;

use App\Models\Venta;
use App\Models\Proveedor;
use App\Observers\ProveedorObserver;
use App\Observers\VentaObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Proveedor::observe(ProveedorObserver::class);
        Venta::observe(VentaObserver::class);
    }
}