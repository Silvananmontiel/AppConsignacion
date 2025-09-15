<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Venta;
use App\Models\Reporte;
use App\Models\Articulo;
use App\Models\Proveedor;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Log; // Importar la Facade de Log
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB; // Importar DB para SUM
use App\Models\ProveedorTiendaAssignment;

class DetalleFacturas extends Component
{
    use WithPagination;

    protected $queryString = [
        'selectedTienda' => ['except' => '', 'as' => 'tienda'],
        'selectedArticuloCod' => ['except' => '', 'as' => 'articulo'],
        'page' => ['except' => 1],
    ];

    public $reporteId;
    public $proveedorId;
    public $reporte;

    public $tiendas;
    public $articulosDisponibles;
    public $selectedTienda;
    public $selectedArticuloCod;

    // Propiedades para almacenar los totales de las columnas
    public $totalStockInicial = 0;
    public $totalCompras = 0;
    public $totalEntradas = 0;
    public $totalVentas = 0;
    public $totalSalidas = 0;
    public $totalStockFinal = 0;

    public function mount($reporte, $proveedor)
    {
        $user = Auth::user();

        // --- VERIFICACIÓN DE SEGURIDAD ---
        if ($user && $user->hasRole('proveedor')) {
            if ((int)$proveedor !== (int)$user->proveedor_id) {
                session()->flash('error', 'Acceso no autorizado. Solo puede ver sus propios detalles.');
                $this->reporte = null;
                $this->proveedorId = null;
                return;
            }
        }   

        $this->reporteId = $reporte;
        $this->proveedorId = $proveedor;
        $this->reporte = Reporte::find($reporte);

        if ($this->reporte) {
            $this->loadFilterOptions();
        }
    }

    public function updatedSelectedTienda()
    {
        $this->resetPage();
    }

    public function updatedSelectedArticuloCod()
    {
        $this->resetPage();
    }

    protected function loadFilterOptions()
    {
        $proveedor = Proveedor::find($this->proveedorId);
        if (!$proveedor) {
            $this->tiendas = collect();
            $this->articulosDisponibles = collect();
            return;
        }

        $articulosDelProveedor = $proveedor->articulos->pluck('cod_articulo');

        if ($articulosDelProveedor->isEmpty()) {
            $this->tiendas = collect();
            $this->articulosDisponibles = collect();
            return;
        }
        
        $ventasQuery = Venta::where('id_reporte', $this->reporteId)
                                      ->whereIn('cod_articulo', $articulosDelProveedor);

        $assignedTiendas = $proveedor->tiendaAssignments()->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty()) {
            $ventasQuery->whereIn('tienda', $assignedTiendas);
        }
        $ventasBaseParaFiltros = $ventasQuery->get();

        $this->tiendas = $ventasBaseParaFiltros->pluck('tienda')
                                               ->unique()
                                               ->filter()
                                               ->sort()
                                               ->values();

        $articuloCodesDisponibles = $ventasBaseParaFiltros->pluck('cod_articulo')->unique();
        $this->articulosDisponibles = Articulo::whereIn('cod_articulo', $articuloCodesDisponibles)
                                               ->select('cod_articulo', 'descripcion')
                                               ->get()
                                               ->map(function($articulo) {
                                                   return [
                                                       'value' => $articulo->cod_articulo,
                                                       'label' => $articulo->descripcion . ' (' . $articulo->cod_articulo . ')'
                                                   ];
                                               })
                                               ->sortBy('label')
                                               ->values();
    }

    public function getVentasProperty()
    {
        if (!$this->reporte || !$this->proveedorId) {
            $this->resetTotals(); // Resetear totales si no hay datos
            return collect()->paginate(70);
        }

        $articuloIdsDelProveedor = Proveedor::find($this->proveedorId)
                                             ->articulos
                                             ->pluck('cod_articulo');

        if ($articuloIdsDelProveedor->isEmpty()) {
            $this->resetTotals(); // Resetear totales si no hay artículos del proveedor
            return collect()->paginate(70);
        }

        $query = Venta::with(['articulo.proveedor'])
                      ->where('id_reporte', $this->reporteId)
                      ->whereIn('cod_articulo', $articuloIdsDelProveedor);

        // --- INICIO: Lógica de filtrado de tiendas basada en asignaciones ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty()) {
            $query->whereIn('tienda', $assignedTiendas);
        }

        // Se aplican los filtros de la UI (si se seleccionaron)
        if (!empty($this->selectedTienda)) {
            $query->where('tienda', $this->selectedTienda);
        }

        if (!empty($this->selectedArticuloCod)) {
            $query->where('cod_articulo', $this->selectedArticuloCod);
        }

        // Clonar la consulta para obtener los totales de todos los registros filtrados
        $totalQuery = clone $query;
        $totals = $totalQuery->select(
            DB::raw('SUM(stock_inicial) as total_stock_inicial'),
            DB::raw('SUM(compras) as total_compras'),
            DB::raw('SUM(entradas) as total_entradas'),
            DB::raw('SUM(ventas) as total_ventas'),
            DB::raw('SUM(salidas) as total_salidas'),
            DB::raw('SUM(stock_final) as total_stock_final')
        )->first();

        // Asigna los totales a las propiedades públicas
        $this->totalStockInicial = $totals->total_stock_inicial ?? 0;
        $this->totalCompras = $totals->total_compras ?? 0;
        $this->totalEntradas = $totals->total_entradas ?? 0;
        $this->totalVentas = $totals->total_ventas ?? 0;
        $this->totalSalidas = $totals->total_salidas ?? 0;
        $this->totalStockFinal = $totals->total_stock_final ?? 0;

        $ventas = $query->paginate(70);

        // --- CÓDIGO DE DEPURACIÓN TEMPORAL ---
        $ventas->each(function($venta) {
            if (is_null($venta->articulo)) {
                Log::warning("DetalleFacturas: Venta ID {$venta->id} (cod_articulo: {$venta->cod_articulo}, tienda: {$venta->tienda}) no tiene un artículo asociado.");
            } elseif (is_null($venta->articulo->cod_articulo)) {
                Log::warning("DetalleFacturas: Artículo asociado a Venta ID {$venta->id} (cod_articulo Venta: {$venta->cod_articulo}) tiene el cod_articulo nulo en la tabla Articulos.");
            }
        });
        // --- FIN CÓDIGO DE DEPURACIÓN TEMPORAL ---

        return $ventas;
    }

    // Método privado para resetear los totales
    private function resetTotals()
    {
        $this->totalStockInicial = 0;
        $this->totalCompras = 0;
        $this->totalEntradas = 0;
        $this->totalVentas = 0;
        $this->totalSalidas = 0;
        $this->totalStockFinal = 0;
    }

    public function render()
    {
        return view('livewire.detalle-facturas', [
            'ventas' => $this->ventas // Usa la propiedad computada para acceder a la colección paginada
        ]);
    }
}
