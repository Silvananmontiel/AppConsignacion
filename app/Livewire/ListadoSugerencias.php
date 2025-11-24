<?php

namespace App\Livewire;

use App\Models\Orden;
use App\Models\Proveedor;
use App\Models\Reporte;
use App\Models\Venta;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;

class ListadoSugerencias extends Component

{
    use WithPagination;

    public $reporteId;

    public $reporte;

    public $proveedores;

    public $proveedorFiltro;
    
    // NUEVO: Almacena las órdenes que ya existen para no tener que consultarlas repetidamente.
    public array $ordenesExistentes = [];

    public function mount($reporte)
    {
        $this->reporteId = $reporte;
        $this->reporte = Reporte::find($this->reporteId);
        // The providers for the filter will be loaded in render() based on available data
    }

    public function verSugerencias(int $proveedorId, string $tienda)
    {
        // Ahora redirigimos a la ruta que muestra la página de sugerencias.
        // Asegúrate de que la ruta 'sugerencias' esté definida en tu archivo de rutas web.
        return $this->redirectRoute('sugerencias', ['reporteId' => $this->reporteId, 'proveedorId' => $proveedorId, 'tienda' => $tienda]);
    }

    public function updatedProveedorFiltro()
    {
        // This will trigger a re-render of the component, which will re-evaluate the grouped suggestions.
        // No explicit action needed here other than what Livewire does by default.
    }

    // Helper method to load existing orders
    private function loadOrdenesExistentes()
    {
        $this->ordenesExistentes = Orden::where('reporte_id', $this->reporteId)
            ->get(['proveedor_id', 'tienda'])
            ->keyBy(fn ($orden) => $orden->proveedor_id . '-' . $orden->tienda)
            ->toArray();
    }

    public function render()
    {
        // 1. Obtener todas las combinaciones únicas de (proveedor_id, tienda) del reporte actual.
        $query = Venta::select('articulos.id_proveedor', 'ventas.tienda')
            ->where('id_reporte', $this->reporteId)
            ->join('articulos', 'ventas.cod_articulo', '=', 'articulos.cod_articulo')
            ->distinct();

        // 2. Aplicar el filtro de proveedor a la consulta inicial para reducir el conjunto de datos.
        if ($this->proveedorFiltro) {
            $query->where('articulos.id_proveedor', $this->proveedorFiltro);
        }

        // 3. Obtener todas las asignaciones de Proveedor-Tienda de una sola vez y agruparlas por proveedor.
        $allAssignments = \App\Models\ProveedorTiendaAssignment::all()->groupBy('proveedor_id');

        // 4. Ejecutar la consulta inicial para obtener las agrupaciones potenciales.
        $potentialAgrupaciones = $query->get();

        // 5. Filtrar estas agrupaciones en PHP basándose en las reglas de asignación.
        $agrupaciones = $potentialAgrupaciones->filter(function ($item) use ($allAssignments) {
            $proveedorId = $item->id_proveedor;
            $tienda = $item->tienda;

            $assignmentsForProveedor = $allAssignments->get($proveedorId);

            // Si un proveedor no tiene asignaciones, todas sus ventas son válidas.
            if (is_null($assignmentsForProveedor) || $assignmentsForProveedor->isEmpty()) {
                return true;
            }

            // Si un proveedor tiene asignaciones, solo las ventas a las tiendas asignadas son válidas.
            return $assignmentsForProveedor->pluck('tienda_nombre')->contains($tienda);
        });

        $proveedorIds = $agrupaciones->pluck('id_proveedor')->unique();
        $proveedoresData = Proveedor::whereIn('id', $proveedorIds)->get()->keyBy('id');

        // Actualizar la propiedad $proveedores para el dropdown de filtro.
        $this->proveedores = $proveedoresData->map(fn($p) => ['id' => $p->id, 'proveedor' => $p->proveedor])->sortBy('proveedor')->values()->all();

        $sugerenciasAgrupadas = $agrupaciones->groupBy('id_proveedor')
            ->mapWithKeys(function ($items, $proveedorId) use ($proveedoresData) {
                return [$proveedorId => [
                    'proveedor' => $proveedoresData->get($proveedorId),
                    'tiendas' => $items->pluck('tienda')->unique()->sort()->values(),
                ]];
            })->sortBy('proveedor.proveedor', SORT_REGULAR, false);

        // Load existing orders
        $this->loadOrdenesExistentes();
        return view('livewire.listado-sugerencias', [
            'sugerenciasAgrupadas' => $sugerenciasAgrupadas,
        ]);
    }
}
 