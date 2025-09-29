<?php



namespace App\Livewire;



use App\Models\Proveedor;
use App\Models\Reporte;
use App\Models\Venta;
use Livewire\Component;



class ListadoSugerencias extends Component

{

    public $reporteId;

    public $reporte;

    public $proveedores;
    public $proveedorFiltro;



    public function mount($reporte)

    {

        $this->reporteId = $reporte;

        $this->reporte = Reporte::find($this->reporteId);
        $this->loadProveedores();
    }


    public function updatedProveedorFiltro()
    {
        // El método render se encargará de filtrar los resultados.
        // No es necesario hacer nada más aquí.
    }

    private function loadProveedores()
    {
        // Carga solo los proveedores que tienen ventas válidas en este reporte.
        // Esto hace que el dropdown de filtro sea más eficiente y relevante.
        $this->proveedores = Proveedor::query()
            ->whereHas('articulos.ventas', function ($query) {
                $query->where('id_reporte', $this->reporteId)
                      ->where(function ($subQuery) {
                          // Condición 1: El proveedor no tiene tiendas asignadas.
                          $subQuery->whereDoesntHave('articulo.proveedor.tiendaAssignments')
                                   // Condición 2: O la tienda de la venta está en la lista de tiendas asignadas.
                                   ->orWhereHas('articulo.proveedor.tiendaAssignments', function ($assignmentQuery) {
                                       // Usamos una subconsulta correlacionada para comparar la tienda de la venta
                                       // con las tiendas asignadas al proveedor de esa venta.
                                       $assignmentQuery->whereColumn('proveedor_tienda_assignments.tienda_nombre', 'ventas.tienda');
                                   });
                      });
            })
            ->orderBy('proveedor')
            ->get(['id', 'proveedor']);
    }

    public function render()

    {
        // 1. Construimos la consulta base para las ventas del reporte.
        $query = Venta::query()
            ->where('id_reporte', $this->reporteId)
            ->whereHas('articulo.proveedor') // Aseguramos que la venta tenga un artículo con proveedor.
            ->with(['articulo.proveedor']); // Eager loading para eficiencia.

        // 2. Aplicamos el filtro de proveedor si se ha seleccionado uno.
        if ($this->proveedorFiltro) {
            $query->whereHas('articulo', function ($q) {
                $q->where('id_proveedor', $this->proveedorFiltro);
            });
        }

        // 3. Aplicamos la lógica de filtrado por asignación de tiendas directamente en la consulta.
        $query->where(function ($subQuery) {
            // Condición 1: El proveedor del artículo no tiene ninguna tienda asignada.
            $subQuery->whereDoesntHave('articulo.proveedor.tiendaAssignments')
                     // Condición 2: O la tienda de la venta coincide con una de las tiendas asignadas al proveedor.
                     ->orWhereHas('articulo.proveedor.tiendaAssignments', function ($assignmentQuery) {
                         $assignmentQuery->whereColumn('proveedor_tienda_assignments.tienda_nombre', 'ventas.tienda');
                     });
        });

        // 4. Ejecutamos la consulta y agrupamos los resultados en PHP.
        $sugerenciasAgrupadas = $query->get()->groupBy('articulo.id_proveedor');

        return view('livewire.listado-sugerencias', [
            'sugerenciasAgrupadas' => $sugerenciasAgrupadas
        ]);
    }
}
