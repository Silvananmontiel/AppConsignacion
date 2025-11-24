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

class SugerenciasModal extends Component
{
    use WithPagination;

    public $reporteId;
    public $proveedorId;
    public $tienda;

    public ?Reporte $reporte = null;
    public ?Proveedor $proveedor = null;

    public bool $showModal = false;
    public array $articulosSeleccionados = [];
    public array $reposicionQuantities = [];
    public ?string $filtroSugerencias = '';

    public function mount(int $reporteId, int $proveedorId, string $tienda)
    {
        $this->reporteId = $reporteId;
        $this->proveedorId = $proveedorId;
        $this->tienda = $tienda;

        Log::info('SugerenciasModal mount called with:', [
            'reporteId' => $this->reporteId,
            'proveedorId' => $this->proveedorId,
            'tienda' => $this->tienda,
        ]);

        // Load report and provider data if IDs are available
        if ($this->reporteId) {
            $this->reporte = Reporte::find($this->reporteId);
        }
        if ($this->proveedorId) {
            $this->proveedor = Proveedor::find($this->proveedorId);
        }

        // Only proceed with data loading if all necessary parameters are present
        if ($this->reporte && $this->proveedor && $this->tienda) {
            $this->resetPage('sugerenciasPage');
            $this->reset(['articulosSeleccionados', 'reposicionQuantities']); // Reset selections
            // No es necesario showModal = true, ya que es una página completa
            $this->inicializarReposiciones();
            $this->inicializarSeleccionados();
            Log::info('SugerenciasModal data initialized successfully.');
        } else {
            Log::warning('SugerenciasModal mount: Missing reporteId, proveedorId, or tienda. Data not loaded.');
            session()->flash('error', 'No se pudo cargar la sugerencia debido a datos incompletos.');
            $this->redirectRoute('listado.sugerencias', ['reporte' => $this->reporteId]);
        }
    }

    // Remove the #[On('open-sugerencias-modal')] attribute and the openModal method
    // as the data is now passed directly via properties and initialized in mount().
    // public function openModal(int $reporteId, int $proveedorId, string $tienda)
    // {
    //     // ... (logic moved to mount)
    // }

    public function closeModal()
    {
        // Redirige de vuelta a la página de listado de sugerencias
        session()->flash('info', 'Operación cancelada.');
        $this->redirectRoute('listado.sugerencias', ['reporte' => $this->reporteId]);
    }


 
 
  
  
        public function generarOrden(): void
    {
        if (!$this->proveedor || !$this->tienda) {
            session()->flash('info', 'No hay datos suficientes para generar la orden. Por favor, vuelva a intentarlo.');
            $this->redirectRoute('listado.sugerencias', ['reporte' => $this->reporteId]);
            return;
        }

        // --- INICIO: LÓGICA MEJORADA PARA ELIMINAR ORDEN COMPLETA ---
        // Si no se selecciona ningún artículo, la intención es eliminar la orden existente para esta tienda.
        if (empty($this->articulosSeleccionados)) {
            $deletedCount = Orden::where('reporte_id', $this->reporteId)
                ->where('proveedor_id', $this->proveedor->id)
                ->where('tienda', $this->tienda)
                ->delete();

            // Si se eliminó al menos un registro, significa que la orden existía y fue borrada.
            if ($deletedCount > 0) {
                session()->flash('message', 'La orden de compra ha sido eliminada correctamente al deseleccionar todos los artículos.');
            } else {
                session()->flash('info', 'No se realizaron cambios. No hay artículos seleccionados y no se encontró una orden existente para eliminar.');
            }
            $this->redirectRoute('listado.sugerencias', ['reporte' => $this->reporteId]);
            return;
        }
        // --- FIN: LÓGICA MEJORADA ---

        // --- INICIO: LÓGICA DE ELIMINACIÓN DE ARTÍCULOS DESELECCIONADOS ---
        // 1. Obtenemos las órdenes originales para esta combinación.
        $ordenesOriginales = Orden::where('reporte_id', $this->reporteId)
            ->where('proveedor_id', $this->proveedor->id)
            ->where('tienda', $this->tienda)
            ->get();

        // 2. Obtenemos las ventas (sugerencias) que AHORA están seleccionadas.
        $ventasSeleccionadas = Venta::whereIn('id', $this->articulosSeleccionados)->get();

        // 3. Identificamos los códigos de artículo de las ventas seleccionadas.
        $codigosArticulosSeleccionados = $ventasSeleccionadas->pluck('cod_articulo')->toArray();

        // 4. Identificamos los códigos de artículo que fueron deseleccionados (estaban en la orden original pero ya no).
        $codigosParaEliminar = $ordenesOriginales->pluck('cod_articulo')->diff($codigosArticulosSeleccionados)->toArray();

        // 5. Si hay artículos para eliminar, los borramos.
        if (!empty($codigosParaEliminar)) {
            Orden::where('reporte_id', $this->reporteId)
                ->where('proveedor_id', $this->proveedor->id)
                ->where('tienda', $this->tienda)
                ->whereIn('cod_articulo', $codigosParaEliminar)
                ->delete();
        }
        
        $correlativoTienda = $ordenesOriginales->first()->correlativo_tienda ?? (Orden::where('tienda', $this->tienda)->max('correlativo_tienda') ?? 0) + 1;
        // --- FIN LÓGICA DE CORRELATIVO ---

        // --- INICIO: LÓGICA DE CREACIÓN/ACTUALIZACIÓN MASIVA CON UPSERT ---
        $datosParaUpsert = [];
        $now = now();

        foreach ($ventasSeleccionadas as $venta)
        {
            $reposicion = $this->reposicionQuantities[$venta->id] ?? 0;

            // Solo procesamos si la reposición es mayor a 0
            if ($reposicion <= 0) {
                continue;
            }
            
            $datosParaUpsert[] = [
                // Columnas para identificar la fila (clave única)
                'reporte_id' => $this->reporteId,
                'proveedor_id' => $this->proveedor->id,
                'tienda' => $this->tienda,
                'cod_articulo' => $venta->cod_articulo,
                // Columnas para actualizar o crear
                'ventas' => $venta->ventas,
                'stock_final' => $venta->stock_final,
                'reposicion' => $reposicion,
                'correlativo_tienda' => $correlativoTienda,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $ordenModificada = false;

        // Si hay datos para insertar/actualizar, los procesamos.
        if (!empty($datosParaUpsert)) {
            Orden::upsert(
                $datosParaUpsert,
                ['reporte_id', 'proveedor_id', 'tienda', 'cod_articulo'], // Clave única para buscar
                ['ventas', 'stock_final', 'reposicion', 'updated_at'] // Columnas a actualizar si se encuentra
            );
            $ordenModificada = true;
        }

        // --- FIN: LÓGICA DE CREACIÓN/ACTUALIZACIÓN MASIVA ---

        // 3. Verificación y mensaje final
        if (!$ordenModificada && empty($codigosParaEliminar)) {
            session()->flash('info', 'No se realizaron cambios. La orden no se modificó porque no hay artículos con cantidad de reposición mayor a cero.');
            $this->redirectRoute('listado.sugerencias', ['reporte' => $this->reporteId]);
            return;
        }

        // 4. Mostramos un mensaje de éxito, cerramos el modal y reseteamos.
        session()->flash('message', '¡Orden de compra generada/actualizada exitosamente!');
        $this->redirectRoute('listado.sugerencias', ['reporte' => $this->reporteId]);
    }

    public function updatedFiltroSugerencias()
    {
        $this->resetPage('sugerenciasPage');
    }

    protected function inicializarReposiciones()
    {
        if (!$this->reporte || !$this->proveedor || !$this->tienda) {
            $this->reposicionQuantities = [];
            return;
        }
    
        $sugerenciasConOrden = Venta::query()
            ->select(
                'ventas.id',
                'ventas.ventas',
                'ventas.stock_final',
                'ordens.reposicion as reposicion_guardada'
            )
            ->join('articulos', 'ventas.cod_articulo', '=', 'articulos.cod_articulo')
            ->leftJoin('ordens', function ($join) {
                $join->on('ventas.cod_articulo', '=', 'ordens.cod_articulo')
                     ->where('ordens.reporte_id', '=', $this->reporteId)
                     ->where('ordens.proveedor_id', $this->proveedor->id)
                     ->where('ordens.tienda', '=', $this->tienda);
            })
            ->where('ventas.id_reporte', $this->reporteId)
            ->where('ventas.tienda', $this->tienda)
            ->where('articulos.id_proveedor', $this->proveedor->id)
            ->get();
    
        $this->reposicionQuantities = $sugerenciasConOrden->mapWithKeys(function ($item) {
            $reposicion = $item->reposicion_guardada ?? ($item->ventas > $item->stock_final ? max(0, $item->ventas - $item->stock_final) : 0);
            return [$item->id => $reposicion];
        })->toArray();
    }

    protected function inicializarSeleccionados()
    {
        if (!$this->reporte || !$this->proveedor || !$this->tienda) {
            $this->articulosSeleccionados = [];
            return;
        }

        // 1. Verificar si ya existe una orden para esta combinación.
        $codigosEnOrden = Orden::where('reporte_id', $this->reporteId)
            ->where('proveedor_id', $this->proveedor->id)
            ->where('tienda', $this->tienda)
            ->pluck('cod_articulo');

        // 2. Obtener los IDs de las ventas correspondientes a esos códigos.
        $query = Venta::query()
            ->join('articulos', 'ventas.cod_articulo', '=', 'articulos.cod_articulo')
            ->where('ventas.id_reporte', $this->reporteId)
            ->where('ventas.tienda', $this->tienda)
            ->where('articulos.id_proveedor', $this->proveedor->id);

        // Si hay artículos en una orden existente, seleccionamos esos.
        // Si no, seleccionamos los que tienen ventas > 0 como fallback.
        if ($codigosEnOrden->isNotEmpty()) {
            $query->whereIn('ventas.cod_articulo', $codigosEnOrden);
        } else {
            $query->where('ventas.ventas', '>', 0);
        }

        $this->articulosSeleccionados = $query->pluck('ventas.id')
            ->map(fn ($id) => (string) $id)
            ->toArray();
    }

    public function getSugerenciasPaginadasProperty()
    {
        if (!$this->reporte || !$this->proveedor || !$this->tienda) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
        }

        $query = Venta::query()
            ->join('articulos', 'ventas.cod_articulo', '=', 'articulos.cod_articulo') // Asegura que el artículo existe
            ->select('ventas.*') // Selecciona todas las columnas de la tabla ventas
            ->where('id_reporte', $this->reporteId)
            ->where('tienda', $this->tienda)
            ->where('articulos.id_proveedor', $this->proveedor->id);


        match ($this->filtroSugerencias) { // Aplica filtros según la selección del usuario
            'con_ventas' => $query->where('ventas', '>', 0),
            'sin_stock' => $query->where('stock_final', '<=', 0),
            'seleccionados' => $query->whereIn('ventas.id', !empty($this->articulosSeleccionados) ? $this->articulosSeleccionados : [-1]),
            default => null,
        };

        return $query->with('articulo')
                     ->orderBy('ventas.cod_articulo')
                     ->paginate(15, ['*'], 'sugerenciasPage');
    }

    public function render()
    {
        return view('livewire.sugerencias-modal');
    }
}
