<?php

namespace App\Livewire;

use App\Models\Orden;
use App\Models\Proveedor;
use App\Models\Reporte;
use App\Models\Venta;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Log;

class ListadoSugerencias extends Component

{
    use WithPagination;

    public $reporteId;

    public $reporte;

    public $proveedores;

    // --- NUEVAS PROPIEDADES PARA EL MODAL ---
    public bool $showSugerenciasModal = false;
    // public array $sugerenciasDetalladas = []; // Se reemplazará por la propiedad computada sugerenciasPaginadas
    public ?Proveedor $proveedorSeleccionado = null;
    public ?string $tiendaSeleccionada = null;

    // NUEVA PROPIEDAD: Almacena los IDs de las ventas seleccionadas.
    public array $articulosSeleccionados = [];

    // NUEVA PROPIEDAD: Almacena las cantidades de reposición editables.
    public array $reposicionQuantities = [];
    // --- FIN NUEVAS PROPIEDADES ---

    // NUEVA PROPIEDAD: Para el filtro del modal de sugerencias.
    public string $filtroSugerencias = '';

    public $proveedorFiltro;

    // NUEVO: Almacena las órdenes que ya existen para no tener que consultarlas repetidamente.
    public array $ordenesExistentes = [];



    public function mount($reporte)

    {

        $this->reporteId = $reporte;

        $this->reporte = Reporte::find($this->reporteId);
        $this->loadProveedores();
    }

    // --- NUEVO MÉTODO PARA CARGAR Y MOSTRAR EL MODAL ---
    public function verSugerencias(int $proveedorId, string $tienda): void
    {
        $this->resetPage('sugerenciasPage'); // Resetea la paginación del modal
        $this->resetModalData(); // Limpiamos datos anteriores
        $this->proveedorSeleccionado = Proveedor::find($proveedorId);
        $this->tiendaSeleccionada = $tienda;
        $this->inicializarReposiciones(); // Inicializa las cantidades de reposición
        $this->inicializarSeleccionados(); // Llama al nuevo método para preseleccionar
        $this->dispatch('abrir-modal'); // Abre el modal usando Alpine.js
    }
    public function closeSugerenciasModal()
    {
        // No reseteamos las propiedades aquí para que sigan disponibles
        // mientras el modal está abierto, incluso si se cierra y se vuelve a abrir
        // con el mismo proveedor/tienda. El reseteo se hará al abrir con nuevos datos.
        $this->dispatch('cerrar-modal');
    }

    private function resetModalData()
    {
        $this->proveedorSeleccionado = null;
        $this->tiendaSeleccionada = null;
        $this->articulosSeleccionados = [];
        $this->reposicionQuantities = [];
    }

    public function generarOrden()
    {
        // 1. Verificación de datos esenciales
        if (!$this->proveedorSeleccionado || !$this->tiendaSeleccionada) {
            session()->flash('info', 'No hay datos suficientes para generar la orden. Por favor, vuelva a intentarlo.');
            $this->dispatch('cerrar-modal');
            $this->resetModalData();
            return;
        }

        // --- INICIO: LÓGICA MEJORADA PARA ELIMINAR ORDEN COMPLETA ---
        // Si no se selecciona ningún artículo, la intención es eliminar la orden existente para esta tienda.
        if (empty($this->articulosSeleccionados)) {
            $deletedCount = Orden::where('reporte_id', $this->reporteId)
                ->where('proveedor_id', $this->proveedorSeleccionado?->id)
                ->where('tienda', $this->tiendaSeleccionada)
                ->delete();

            // Si se eliminó al menos un registro, significa que la orden existía y fue borrada.
            if ($deletedCount > 0) {
                session()->flash('message', 'La orden de compra ha sido eliminada correctamente al deseleccionar todos los artículos.');
            }
            $this->dispatch('cerrar-modal');
            $this->resetModalData();
            return; // Finalizamos la ejecución aquí.
        }
        // --- FIN: LÓGICA MEJORADA ---

        // --- INICIO: LÓGICA DE ELIMINACIÓN DE ARTÍCULOS DESELECCIONADOS ---
        // 1. Obtenemos las órdenes originales para esta combinación.
        $ordenesOriginales = \App\Models\Orden::where('reporte_id', $this->reporteId)
            ->where('proveedor_id', $this->proveedorSeleccionado?->id)
            ->where('tienda', $this->tiendaSeleccionada)
            ->get();

        // 2. Obtenemos las ventas (sugerencias) que AHORA están seleccionadas.
        $ventasSeleccionadas = Venta::whereIn('id', $this->articulosSeleccionados)->get();

        // 3. Identificamos los códigos de artículo de las ventas seleccionadas.
        $codigosArticulosSeleccionados = $ventasSeleccionadas->pluck('cod_articulo')->toArray();

        // 4. Identificamos los códigos de artículo que fueron deseleccionados (estaban en la orden original pero ya no).
        $codigosParaEliminar = $ordenesOriginales->pluck('cod_articulo')->diff($codigosArticulosSeleccionados)->toArray();

        // 5. Si hay artículos para eliminar, los borramos.
        if (!empty($codigosParaEliminar)) {
            \App\Models\Orden::where('reporte_id', $this->reporteId)
                ->where('proveedor_id', $this->proveedorSeleccionado?->id)
                ->where('tienda', $this->tiendaSeleccionada)
                ->whereIn('cod_articulo', $codigosParaEliminar)
                ->delete();
        }
        
        $correlativoTienda = $ordenesOriginales->first()->correlativo_tienda ?? (\App\Models\Orden::where('tienda', $this->tiendaSeleccionada)->max('correlativo_tienda') ?? 0) + 1;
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
                'proveedor_id' => $this->proveedorSeleccionado?->id,
                'tienda' => $this->tiendaSeleccionada,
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
            \App\Models\Orden::upsert(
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
            $this->dispatch('cerrar-modal');
            $this->resetModalData();
            return;
        }

        // 4. Mostramos un mensaje de éxito, cerramos el modal y reseteamos.
        session()->flash('message', '¡Orden de compra generada/actualizada exitosamente!');
        $this->dispatch('cerrar-modal');
        $this->resetModalData();
    }

    public function updatedProveedorFiltro()
    {

    }

    private function loadProveedores()
    {
        // Optimización: Obtenemos solo los proveedores que tienen ventas en este reporte
        // y cumplen con las reglas de asignación de tiendas.
        $proveedorIds = Venta::where('id_reporte', $this->reporteId)
            ->whereHas('articulo.proveedor', function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->whereDoesntHave('tiendaAssignments')
                             ->orWhereHas('tiendaAssignments', function ($assignmentQuery) {
                                 $assignmentQuery->whereColumn('proveedor_tienda_assignments.tienda_nombre', 'ventas.tienda');
                             });
                });
            })
            ->join('articulos', 'ventas.cod_articulo', '=', 'articulos.cod_articulo')
            ->distinct('articulos.id_proveedor')->pluck('articulos.id_proveedor');

        $this->proveedores = Proveedor::whereIn('id', $proveedorIds)->orderBy('proveedor')->get(['id', 'proveedor']);
    }

    /**
     * Propiedad computada para obtener las sugerencias paginadas para el modal.
     */
    public function getSugerenciasPaginadasProperty()
    {
        if (!$this->reporte || !$this->proveedorSeleccionado || !$this->tiendaSeleccionada) {
            // Devuelve un paginador vacío si no hay datos para evitar errores.
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
        }

        $query = Venta::query()
            ->where('id_reporte', $this->reporteId)
            ->where('tienda', $this->tiendaSeleccionada)
            ->whereHas('articulo', function ($query) {
                $query->where('id_proveedor', $this->proveedorSeleccionado->id);
            });

        // Aplicar filtros según la selección
        match ($this->filtroSugerencias) {
            'con_ventas' => $query->where('ventas', '>', 0),
            'sin_stock' => $query->where('stock_final', '<=', 0),
            'seleccionados' => $query->whereIn('id', $this->articulosSeleccionados),
            default => null, // No se aplica filtro adicional
        };

        return $query->with('articulo')
                     ->orderBy('cod_articulo')
                     ->paginate(15, ['*'], 'sugerenciasPage');
    }

    /**
     * Resetea la paginación del modal cuando el filtro cambia.
     */
    public function updatedFiltroSugerencias()
    {
        $this->resetPage('sugerenciasPage');
    }

    /**
     * NUEVO: Inicializa las cantidades de reposición sugeridas.
     */
    protected function inicializarReposiciones()
    {
        if (!$this->reporte || !$this->proveedorSeleccionado || !$this->tiendaSeleccionada) {
            $this->reposicionQuantities = [];
            return;
        }
    
        // --- INICIO: LÓGICA OPTIMIZADA ---
        // Realizamos una sola consulta para obtener todas las sugerencias (ventas) y, si existen,
        // sus correspondientes datos de la orden (reposicion guardada).
        $sugerenciasConOrden = Venta::query()
            ->select(
                'ventas.id',
                'ventas.ventas',
                'ventas.stock_final',
                'ordens.reposicion as reposicion_guardada' // Obtenemos la reposición de la tabla ordens si existe
            )
            ->join('articulos', 'ventas.cod_articulo', '=', 'articulos.cod_articulo')
            ->leftJoin('ordens', function ($join) {
                $join->on('ventas.cod_articulo', '=', 'ordens.cod_articulo')
                     ->where('ordens.reporte_id', '=', $this->reporteId)
                     ->where('ordens.proveedor_id', $this->proveedorSeleccionado->id)
                     ->where('ordens.tienda', '=', $this->tiendaSeleccionada);
            })
            ->where('ventas.id_reporte', $this->reporteId)
            ->where('ventas.tienda', $this->tiendaSeleccionada)
            ->where('articulos.id_proveedor', $this->proveedorSeleccionado->id)
            ->get();
    
        // Ahora, en un solo bucle, asignamos la cantidad de reposición.
        // Si 'reposicion_guardada' no es nula, la usamos. Si no, calculamos la sugerencia.
        $this->reposicionQuantities = $sugerenciasConOrden->mapWithKeys(function ($item) {
            $reposicion = $item->reposicion_guardada ?? ($item->ventas > $item->stock_final ? max(0, $item->ventas - $item->stock_final) : 0);
            return [$item->id => $reposicion];
        })->toArray();
        // --- FIN: LÓGICA OPTIMIZADA ---
    }

    /**
     * NUEVO: Preselecciona los artículos que ya están en una orden existente.
     */
    protected function inicializarSeleccionados()
    {
        if (!$this->reporte || !$this->proveedorSeleccionado || !$this->tiendaSeleccionada) {
            $this->articulosSeleccionados = [];
            return;
        }

        // --- INICIO: LÓGICA OPTIMIZADA ---
        // Obtenemos directamente los IDs de las 'ventas' que tienen una correspondencia en 'ordens'
        // para esta combinación, usando un join en lugar de subconsultas.
        $this->articulosSeleccionados = Venta::query()
            ->join('ordens', 'ventas.cod_articulo', '=', 'ordens.cod_articulo')
            ->where('ventas.id_reporte', $this->reporteId)
            ->where('ventas.tienda', $this->tiendaSeleccionada)
            ->where('ordens.reporte_id', $this->reporteId)
            ->where('ordens.proveedor_id', $this->proveedorSeleccionado->id)
            ->where('ordens.tienda', $this->tiendaSeleccionada)
            ->pluck('ventas.id') // CORRECCIÓN: Especificamos la tabla para evitar ambigüedad.
            ->map(fn ($id) => (string) $id) // Convertimos a string para el checkbox.
            ->toArray();
        // --- FIN: LÓGICA OPTIMIZADA ---
    }

    public function render()

    {
        // --- INICIO: LÓGICA OPTIMIZADA PARA AGRUPAR ---
        // 1. Construimos la consulta base para obtener las combinaciones únicas de proveedor y tienda.
        $query = Venta::select('articulos.id_proveedor', 'ventas.tienda')
            ->where('id_reporte', $this->reporteId)
            ->join('articulos', 'ventas.cod_articulo', '=', 'articulos.cod_articulo')
            ->join('proveedores', 'articulos.id_proveedor', '=', 'proveedores.id')
            ->distinct();

        // 2. Aplicamos el filtro de proveedor si se ha seleccionado.
        if ($this->proveedorFiltro) {
            $query->where('articulos.id_proveedor', $this->proveedorFiltro);
        }

        // 3. Aplicamos la lógica de filtrado por asignación de tiendas.
        $query->where(function ($q) {
            $q->whereNotExists(function ($subQuery) {
                $subQuery->select(\DB::raw(1))
                         ->from('proveedor_tienda_assignments')
                         ->whereColumn('proveedor_tienda_assignments.proveedor_id', 'articulos.id_proveedor');
            })->orWhereExists(function ($subQuery) {
                $subQuery->select(\DB::raw(1))
                         ->from('proveedor_tienda_assignments')
                         ->whereColumn('proveedor_tienda_assignments.proveedor_id', 'articulos.id_proveedor')
                         ->whereColumn('proveedor_tienda_assignments.tienda_nombre', 'ventas.tienda');
            });
        });

        $agrupaciones = $query->get();

        $proveedorIds = $agrupaciones->pluck('id_proveedor')->unique();
        $proveedoresData = Proveedor::whereIn('id', $proveedorIds)->get()->keyBy('id');

        $sugerenciasAgrupadas = $agrupaciones->groupBy('id_proveedor')
            ->mapWithKeys(function ($items, $proveedorId) use ($proveedoresData) {
                return [$proveedorId => [
                    'proveedor' => $proveedoresData->get($proveedorId),
                    'tiendas' => $items->pluck('tienda')->unique()->sort()->values(),
                ]];
            })->sortBy('proveedor.proveedor', SORT_REGULAR, false);

        $this->ordenesExistentes = \App\Models\Orden::where('reporte_id', $this->reporteId)
            ->get(['proveedor_id', 'tienda'])
            ->keyBy(fn ($orden) => $orden->proveedor_id . '-' . $orden->tienda)
            ->toArray();
        return view('livewire.listado-sugerencias', [
            'sugerenciasAgrupadas' => $sugerenciasAgrupadas,
            'sugerenciasPaginadas' => $this->sugerenciasPaginadas, 
        ]);
    }
}
 