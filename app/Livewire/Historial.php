<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Historial as HistorialModel;
use App\Models\Proveedor;
use Illuminate\Support\Facades\DB;
use App\Models\Venta;
use App\Models\Movimiento;
use App\Models\Articulo;
use App\Models\Reporte;

class Historial extends Component
{
    public $filtroTienda = '';
    public $filtroProveedor = '';

    // Propiedad para el ID del reporte que se está consultando
    public $reporteId;

    public $tiendas = [];
    public $proveedores = [];
    
    public bool $showViewModal = false;
    public ?HistorialModel $viewingRecord = null;
    public ?Venta $currentVenta = null;

    /**
     * El método mount ahora recibe el ID del reporte.
     * Si se pasa un objeto Reporte (por Route Model Binding), se usa su ID.
     * Si se pasa un ID numérico, se usa directamente.
     */
    public function mount($reporte = null)
    {
        // Aseguramos que $this->reporteId se establezca correctamente
        if ($reporte instanceof Reporte) {
            $this->reporteId = $reporte->id;
        } elseif (is_numeric($reporte)) {
            $this->reporteId = (int) $reporte; // Convertir a entero para asegurar tipo
        } else {
            $this->reporteId = null; // Si no se pasa un reporte, no hay filtro por reporte
        }

        // --- LÍNEA DE DEPURACIÓN ---
        // Descomenta la siguiente línea para verificar qué ID de reporte está recibiendo el componente
        // dd('Reporte ID recibido en mount:', $this->reporteId);
        // --- FIN LÍNEA DE DEPURACIÓN ---

        // Cargar tiendas relevantes. Si hay un reporteId, filtrar por ese reporte.
        $tiendasQuery = HistorialModel::query()
            ->select('tienda')
            ->distinct()
            ->whereNotNull('tienda')
            ->where('tienda', '!=', '')
            ->orderBy('tienda');
        
        if ($this->reporteId) {
            $tiendasQuery->where('reporte_id', $this->reporteId);
        }
        $this->tiendas = $tiendasQuery
            ->pluck('tienda')
            ->map(fn($nombre) => ['id' => $nombre, 'name' => $nombre])
            ->values()
            ->toArray();

        // Cargar proveedores. Por ahora, se cargan todos y el filtro se aplica en render.
        $this->proveedores = Proveedor::orderBy('proveedor')
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->proveedor,
            ])
            ->toArray();
    }

    /**
     * Abre el modal de visualización y carga los datos del registro seleccionado.
     *
     * @param int $historialId El ID del registro de historial a ver.
     */
    public function viewRecord(int $historialId)
    {
        $this->viewingRecord = HistorialModel::with('articulo.proveedor', 'reporte')->find($historialId);

        if ($this->viewingRecord) {
            $this->currentVenta = Venta::with('articulo')->find($this->viewingRecord->id_venta);
            
            // ...
$movimientosQuery = Movimiento::query()
    ->where('cod_articulo', $this->viewingRecord->cod_articulo)
    ->where('tienda', $this->viewingRecord->tienda)
    ->where('id_reporte', $this->viewingRecord->reporte_id);

            // Si la observación es sobre una Devolución a Cliente o similar,
            // o si es una entrada, buscamos 'DCLI' o 'Ajue'.
            if (
                $this->viewingRecord->observacion === 'Devolución a Cliente' || // Condición original
                stripos($this->viewingRecord->observacion, 'devolu') !== false || // Búsqueda más flexible
                $this->viewingRecord->entradas_anterior > 0 // Si fue una entrada
            ) {
                // Incluir 'DCLI' para devoluciones de cliente y 'Ajue' para entradas/ajustes
                $movimientosQuery->whereIn('tipo_operacion', ['DCLI', 'Ajue']);
            } 
            // Si la observación es sobre una Devolución a Proveedor o es una salida
            elseif (
                $this->viewingRecord->observacion === 'Devolución a Proveedor' ||
                stripos($this->viewingRecord->observacion, 'dprov') !== false ||
                $this->viewingRecord->salidas_anterior > 0
            ) {
                // Incluir 'Dprov' para devoluciones a proveedor y 'Ajus' para salidas/ajustes
                $movimientosQuery->whereIn('tipo_operacion', ['Ajus', 'Dprov']);
            }

            else {
                
}


            $this->viewingRecord->movimientos = $movimientosQuery->get();
            
            $this->showViewModal = true;
        }
    }

    /**
     * Cierra el modal de visualización y reinicia las propiedades.
     */
    public function closeViewModal()
    {
        $this->showViewModal = false;
        $this->viewingRecord = null;
        $this->currentVenta = null;
    }

    public function render()
    {
        $query = HistorialModel::query()
            ->leftJoin('articulos', 'historial.cod_articulo', '=', 'articulos.cod_articulo')
            ->select(
                'historial.*',
                \DB::raw('COALESCE(articulos.descripcion, "Descripción no encontrada") as articulo_descripcion')
            )
            ->orderBy('historial.fecha_ajuste', 'desc');

        // APLICAR FILTRO CRÍTICO: Solo mostrar registros del reporte actual
        if ($this->reporteId) {
            $query->where('historial.reporte_id', $this->reporteId);
        }

        if ($this->filtroTienda) {
            $query->where('historial.tienda', $this->filtroTienda);
        }

        if ($this->filtroProveedor) {
            // Para filtrar por proveedor en el historial, necesitamos unir con la tabla de articulos
            // y luego con la tabla de proveedores si no lo hacemos en el join principal.
            // Ya tenemos el leftJoin con articulos, así que podemos usarlo.
            $query->where('articulos.id_proveedor', $this->filtroProveedor);
        }

        $historialRecords = $query->get();

        return view('livewire.historial', [
            'historialRecords' => $historialRecords,
            'tiendas' => $this->tiendas,
            'proveedores' => $this->proveedores,
            'reporteId' => $this->reporteId, // Pasa el reporteId a la vista
        ]);
    }
}