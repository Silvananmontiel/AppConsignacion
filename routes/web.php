<?php

use App\Livewire\Settings\Appearance;
use Illuminate\Support\Facades\Auth;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use App\Livewire\users\UserCreate;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReporteController;
use App\Livewire\FormularioRporte; // Asumo que el nombre de la clase es FormularioRporte
use App\Livewire\ListaReportes;
use App\Livewire\Ajustes;
use App\Livewire\Historial;
use App\Livewire\Proveedores;
use App\Livewire\ArticuloProveedores;
use App\Livewire\FacturaProveedor;
use App\Livewire\FacturaAdmin;
use App\Livewire\DetalleFacturas;
use App\Livewire\VerVentas;
use App\Livewire\Costo_articulo;
use App\Livewire\ImportadorArticulos;
use App\Livewire\ImportadorCostos;
use App\Livewire\SugerenciaReporte;
use App\Livewire\ListadoSugerencias;
use App\Livewire\SugerenciaCompra;
use App\Livewire\SugerenciasModal;
use App\Livewire\CargaComprobante;
use App\Livewire\ComprobantesProveedor;
use App\Livewire\ComprobantesAdministracion;







Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();

        if ($user->hasRole(['sistemas', 'compras'])) {
            return redirect()->route('formulario');
        }

        if ($user->hasRole('proveedor')) {
            return redirect()->route('facturaProveedor');
        }

        if ($user->hasRole('administracion')) {
            return redirect()->route('factura-Admin');
        }

        // Redirección por defecto si no se cumple ninguna de las anteriores
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Ruta para el componente Livewire de página completa
// Asegúrate de que el nombre de la clase sea FormularioReporte (con 'e') si es así en tu archivo
Route::get('/formulario', FormularioRporte::class)->middleware(['auth', 'verified', 'role:sistemas|compras'])->name('formulario');
Route::get('/ImportadorArticulos', ImportadorArticulos::class)->middleware(['auth', 'verified', 'role:sistemas|compras'])->name('ImportadorArticulos');
Route::get('/reportes', ListaReportes::class)->middleware(['auth', 'verified',  'role:sistemas|compras|auditoria'])->name('reportes');
Route::get('/historial/{reporte?}', Historial::class)->middleware(['auth', 'verified',  'role:sistemas|compras|auditoria'])->name('historial');

Route::get('/carga-comprobante/{reporteId}/{proveedorId}', CargaComprobante::class)->middleware(['auth', 'verified', 'role:sistemas|administracion'])->name('carga-comprobante');
Route::get('/comprobantes-proveedor', ComprobantesProveedor::class)->middleware(['auth', 'verified', 'role:proveedor|sistemas'])->name('comprobantes-proveedor');
Route::get('/comprobantes-administracion', ComprobantesAdministracion::class)->middleware(['auth', 'verified', 'role:administracion|sistemas'])->name('comprobantes-administracion');


// Rutas de Proveedores
Route::get('/proveedores', Proveedores::class)->middleware(['auth', 'verified', 'role:sistemas|compras|administracion|auditoria'])->name('proveedores'); // Ruta principal de proveedores
Route::get('/proveedores/{proveedorId}/articulos', ArticuloProveedores::class)->middleware(['auth', 'verified',  'role:sistemas|compras|administracion|auditoria'])->name('proveedores.articulos'); // Ruta para artículos de un proveedor

// Rutas de Facturas y Ventas
Route::get('/facturaProveedor', FacturaProveedor::class)->middleware(['auth', 'verified',  'role:sistemas|proveedor|compras|administracion|auditoria'])->name('facturaProveedor');
Route::get('/factura-Admin', FacturaAdmin::class)->middleware(['auth', 'verified',  'role:sistemas|administracion|compras|auditoria'])->name('factura-Admin');
Route::get('/detalle-facturas/{reporte}/{proveedor}', DetalleFacturas::class)->middleware(['auth', 'verified',  'role:sistemas|administracion|proveedor|compras|auditoria'])->name('detalle.facturas');
Route::get('/importar-costos', ImportadorCostos::class)->middleware(['auth', 'verified', 'role:sistemas|compras'])->name('importar.costos');
Route::get('/sugerencia-reporte', SugerenciaReporte::class)->middleware(['auth', 'verified', 'role:sistemas|compras'])->name('sugerencia.reporte');
Route::get('/listado-sugerencias/{reporte}', ListadoSugerencias::class)->middleware(['auth', 'verified', 'role:sistemas|compras'])->name('listado.sugerencias');



Route::get('/orden-compra/{reporteId}/{proveedorId}', SugerenciaCompra::class)
    ->middleware(['auth', 'verified', 'role:sistemas|compras'])
    ->name('orden.compra');

Route::get('/sugerencias/reporte/{reporteId}/proveedor/{proveedorId}/tienda/{tienda}', SugerenciasModal::class)
    ->middleware(['auth', 'verified', 'role:sistemas|compras'])
    ->name('sugerencias');



    // **IMPORTANTE: RUTA CORREGIDA PARA VerVentas**
Route::get('/ver-ventas/{reporte}/{proveedor}', VerVentas::class)->middleware(['auth', 'verified', 'role:sistemas|administracion|proveedor|compras|auditoria'])->name('ver-ventas');
// Route::get('/sugerencia-compra/{reporteId}/{proveedorId}/{tienda}', SugerenciaCompra::class)
//     ->middleware(['auth', 'verified', 'role:sistemas|compras'])
//     ->name('sugerencia.compra');
// Rutas de Ajustes
Route::get('/ajustes/{reporte}', Ajustes::class)->middleware(['auth', 'verified', 'role:sistemas|compras'])->name('ajustes');    
Route::post('/api/importar-excel', [ReporteController::class, 'iniciarImportacion'])->name('iniciar-importacion');
Route::get('/api/import-progress/{batchId}', [ReporteController::class, 'importProgress'])->name('importar-progreso');
// -

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', Profile::class)->name('settings.profile');
    Route::get('settings/password', Password::class)->name('settings.password');
    Route::get('settings/appearance', Appearance::class)->name('settings.appearance');
    Route::get('users/create', UserCreate::class)->middleware('auth', 'role:sistemas')->name('users.create');
    
});

require __DIR__.'/auth.php';