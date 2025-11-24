<?php

namespace App\Livewire;

use App\Models\Articulo;
use App\Models\Orden;
use App\Models\Proveedor;
use App\Models\Reporte;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\WithPagination;
use Livewire\Component;

class SugerenciaCompra extends Component
{
    use WithPagination;

    public ?Reporte $reporte = null;
    public ?Proveedor $proveedor = null;
    public $tiendas = [];
    public $tiendaSeleccionada;
    public $numeroControl; // Nueva propiedad para el número de control

    // --- PROPIEDADES PARA MODAL DE AÑADIR ARTÍCULO ---
    public bool $showAddArticuloModal = false;
    public array $nuevasReposiciones = [];
    public string $searchTermModal = '';
    public array $articulosSeleccionadosParaAnadir = []; // Para checkboxes en el modal
    public bool $seleccionarTodos = false; // Para "select all" checkbox
    public ?string $filtroArticulosModal = ''; // Para el nuevo filtro dropdown

    // --- PROPIEDADES PARA MODAL DE ELIMINACIÓN ---
    public bool $showDeleteConfirmationModal = false;
    public ?Orden $ordenParaEliminar = null;

    public function mount($reporteId, $proveedorId)
    {
        $this->reporte = Reporte::find($reporteId);
        $this->proveedor = Proveedor::find($proveedorId);

        if (!$this->reporte || !$this->proveedor) {
            // Manejar el caso en que no se encuentren los datos
            abort(404, 'Reporte o proveedor no encontrado.');
        }

        // Obtener las tiendas únicas para este reporte y proveedor desde la tabla 'ordenes'
        $this->tiendas = Orden::where('reporte_id', $this->reporte->id)
            ->where('proveedor_id', $this->proveedor->id)
            ->distinct()
            ->pluck('tienda')
            ->map(fn ($tienda) => ['id' => $tienda, 'name' => $tienda])
            ->toArray();

        // Seleccionar la primera tienda por defecto
        if (!empty($this->tiendas)) {
            $this->tiendaSeleccionada = $this->tiendas[0]['id'];
            $this->generarNumeroControl(); // Generar el número de control inicial
        }
    }

    public function updatedTiendaSeleccionada()
    {
        $this->generarNumeroControl(); // Regenerar al cambiar de tienda
        $this->dispatch('$refresh'); // Forzar recarga de la propiedad computada 'ordenes'
    }

    /**
     * Genera el número de control para MOSTRAR, basado en el correlativo
     * ya guardado en la base de datos para la tienda seleccionada.
     * El formato es PREFIJO-CORRELATIVO (ej. BM-00001).
     */
    private function generarNumeroControl()
    {
        if (!$this->tiendaSeleccionada) {
            $this->numeroControl = null;
            return;
        }

        $prefijo = $this->getPrefijoTienda($this->tiendaSeleccionada);

        // Buscamos el correlativo ya guardado para esta combinación de reporte, proveedor y tienda.
        // Todos los items de esta orden tendrán el mismo correlativo.
        $correlativoGuardado = Orden::where('reporte_id', $this->reporte->id)
            ->where('proveedor_id', $this->proveedor->id)
            ->where('tienda', $this->tiendaSeleccionada)
            ->value('correlativo_tienda');

        $this->numeroControl = $correlativoGuardado
            ? $prefijo . '-' . str_pad($correlativoGuardado, 5, '0', STR_PAD_LEFT)
            : 'N/A'; // Si no hay orden, no se muestra número.
    }

    public function getOrdenesProperty()
    {
        if (!$this->tiendaSeleccionada) {
            return collect();
        }

        // Obtenemos las órdenes para la tienda seleccionada
        $ordenes = Orden::where('reporte_id', $this->reporte->id)
            ->where('proveedor_id', $this->proveedor->id)
            ->where('tienda', $this->tiendaSeleccionada)
            // Eager loading para el artículo y sus costos, ordenados por fecha descendente
            ->with(['articulo.costos' => fn($query) => $query->orderBy('desde', 'desc')])
            ->get();
        
        // Obtenemos la fecha de inicio del reporte para buscar el costo correcto
        $reporteFechaDesde = $this->reporte->fecha_desde;

        // Calculamos el costo y el total para cada ítem
        return $ordenes->map(function ($orden) use ($reporteFechaDesde) {
            // Buscamos el primer costo cuya fecha 'desde' sea menor o igual a la del reporte
            $costoCorrecto = $orden->articulo->costos->first(function ($costo) use ($reporteFechaDesde) {
                return $costo->desde <= $reporteFechaDesde;
            });

            $costo = $costoCorrecto->costo ?? 0;
            $orden->costo_unitario = $costo;
            $orden->total_item = $orden->reposicion * $costo;
            return $orden;
        });
    }

    /**
     * Exporta todas las órdenes del proveedor y reporte a un PDF consolidado.
     */
    public function exportarPdf()
    {
        // 1. Obtener todas las órdenes para el reporte y proveedor, sin filtrar por tienda.
        $ordenes = Orden::where('reporte_id', $this->reporte->id)
            ->where('proveedor_id', $this->proveedor->id)
            ->with(['articulo.costos' => fn($query) => $query->orderBy('desde', 'desc')])
            ->orderBy('tienda')
            ->get();

        if ($ordenes->isEmpty()) {
            session()->flash('info', 'No hay órdenes para exportar a PDF.');
            return;
        }

        $reporteFechaDesde = $this->reporte->fecha_desde;

        // 2. Procesar y agrupar por tienda
        $ordenesAgrupadas = $ordenes->groupBy('tienda')->map(function ($itemsTienda) use ($reporteFechaDesde) {
            $totalTienda = 0;

            $itemsProcesados = $itemsTienda->map(function ($orden) use ($reporteFechaDesde, &$totalTienda) {
                $costoCorrecto = $orden->articulo->costos->first(function ($costo) use ($reporteFechaDesde) {
                    return $costo->desde <= $reporteFechaDesde;
                });

                $costo = $costoCorrecto->costo ?? 0;
                $orden->costo_unitario = $costo;
                $orden->total_item = $orden->reposicion * $costo;
                $totalTienda += $orden->total_item;
                return $orden;
            });

            // Generar el número de control para esta tienda
            $correlativo = $itemsTienda->first()->correlativo_tienda;
            $prefijo = $this->getPrefijoTienda($itemsTienda->first()->tienda);
            $numeroControl = $prefijo . '-' . str_pad($correlativo, 5, '0', STR_PAD_LEFT);

            return [
                'items' => $itemsProcesados,
                'total_tienda' => $totalTienda,
                'numero_control' => $numeroControl,
            ];
        });

        $granTotal = $ordenesAgrupadas->sum('total_tienda');

        // 3. Cargar la vista del PDF con los datos
        $pdf = Pdf::loadView('livewire.pdf.orden-compra-consolidada', [
            'reporte' => $this->reporte,
            'proveedor' => $this->proveedor,
            'ordenesAgrupadas' => $ordenesAgrupadas,
            'granTotal' => $granTotal,
        ]);

        // 4. Generar un nombre de archivo sanitizado y enviarlo al navegador.
        // Se reemplazan los caracteres / y \ para evitar errores en la cabecera Content-Disposition.
        $proveedorNombreSanitizado = str_replace(['/', '\\'], '-', $this->proveedor->proveedor);
        $nombreArchivo = 'Ord. de Compra' . '-' . $proveedorNombreSanitizado . '-' . now()->format('d-m-Y') . '.pdf';

        // Usamos stream() para que el PDF se muestre en el navegador en lugar de descargarse directamente.
        // Si prefieres que se descargue, usa ->download($nombreArchivo)
        return response()->streamDownload(fn() => print($pdf->output()), $nombreArchivo);
    }

    // --- MÉTODOS PARA AÑADIR ARTÍCULO ---

    public function openAddArticuloModal()
    {
        $this->reset(['nuevasReposiciones', 'searchTermModal']);
        $this->resetValidation();
        $this->resetPage('articulosPage'); // Resetea la paginación del modal
        $this->showAddArticuloModal = true;
    }
    public function closeAddArticuloModal()
    {
        $this->showAddArticuloModal = false;
    }

    public function updatedSearchTerm()
    {
        $this->resetPage('articulosPage');
    }

    public function agregarArticulo()
    {
        // Filtrar solo los artículos que tienen una cantidad de reposición válida
        $articulosParaAnadir = collect($this->nuevasReposiciones)->filter(function ($cantidad) {
            return is_numeric($cantidad) && $cantidad > 0;
        });

        if ($articulosParaAnadir->isEmpty()) {
            session()->flash('info', 'No se ha especificado una cantidad de reposición para ningún artículo.');
            return;
        }

        // Obtener el correlativo de la tienda. Si no existe, se genera uno nuevo.
        $correlativoTienda = $this->ordenes->first()->correlativo_tienda ?? (Orden::where('tienda', $this->tiendaSeleccionada)->max('correlativo_tienda') ?? 0) + 1;

        $nuevasOrdenes = [];
        $now = now();

        // Obtener los registros de 'ventas' para los artículos seleccionados de una sola vez
        $ventasInfo = \App\Models\Venta::where('id_reporte', $this->reporte->id)
            ->where('tienda', $this->tiendaSeleccionada)
            ->whereIn('cod_articulo', $articulosParaAnadir->keys())
            ->get()
            ->keyBy('cod_articulo');

        foreach ($articulosParaAnadir as $codArticulo => $cantidad) {
            $venta = $ventasInfo->get($codArticulo);

            $nuevasOrdenes[] = [
                'reporte_id' => $this->reporte->id,
                'proveedor_id' => $this->proveedor->id,
                'tienda' => $this->tiendaSeleccionada,
                'cod_articulo' => $codArticulo,
                'ventas' => $venta->ventas ?? 0,
                'stock_final' => $venta->stock_final ?? 0,
                'reposicion' => $cantidad,
                'correlativo_tienda' => $correlativoTienda,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($nuevasOrdenes)) {
            Orden::insert($nuevasOrdenes);
            session()->flash('message', 'Artículos añadidos a la orden correctamente.');
        }

        $this->closeAddArticuloModal();
        $this->dispatch('$refresh'); // Forzar recarga de la propiedad computada 'ordenes'
    }

    // --- MÉTODOS PARA ELIMINAR ARTÍCULO ---

    public function updated($propertyName)
    {
        if ($propertyName === 'searchTermModal') {
            $this->resetPage('articulosPage');
        }
    }

    public function confirmDeleteArticulo(int $ordenId)
    {
        $this->ordenParaEliminar = Orden::find($ordenId);
        $this->showDeleteConfirmationModal = true;
    }

    public function eliminarArticulo()
    {
        $this->ordenParaEliminar?->delete();
        session()->flash('message', 'Artículo eliminado de la orden.');
        $this->showDeleteConfirmationModal = false;
        $this->dispatch('$refresh');
    }

    /**
     * Resetea la paginación del modal cuando el filtro cambia.
     */
    public function updatedFiltroArticulosModal()
    {
        $this->resetPage('articulosPage');
    }

    /**
     * Propiedad computada para obtener los artículos a añadir en el modal.
     */
    public function getArticulosParaAnadirProperty()
    {
        // --- INICIO: LÓGICA PARA EXCLUIR ARTÍCULOS EXISTENTES ---
        // 1. Obtener los códigos de los artículos que ya están en la orden para la tienda seleccionada.
        $codigosExistentes = Orden::where('reporte_id', $this->reporte->id)
            ->where('proveedor_id', $this->proveedor->id)
            ->where('tienda', $this->tiendaSeleccionada)
            ->pluck('cod_articulo');
        // --- FIN: LÓGICA PARA EXCLUIR ARTÍCULOS EXISTENTES ---

        // Query base para todos los artículos del proveedor.
        $query = Articulo::where('id_proveedor', $this->proveedor->id)
                         ->with('ventas'); // Eager load para optimizar

        // Aplicar filtro de búsqueda si existe
        if (strlen($this->searchTermModal) >= 3) {
            $query->where(function ($q) {
                $q->where('cod_articulo', 'like', '%' . $this->searchTermModal . '%')
                  ->orWhere('descripcion', 'like', '%' . $this->searchTermModal . '%');
            });
        }

        // 2. Excluir los artículos que ya existen en la orden.
        $query->whereNotIn('cod_articulo', $codigosExistentes);

        // Obtener los códigos de los artículos que tienen información de venta para este reporte y tienda
        $codigosConVenta = \App\Models\Venta::where('id_reporte', $this->reporte->id)
            ->where('tienda', $this->tiendaSeleccionada)
            ->pluck('cod_articulo');

        // Aplicar filtros de modal según la selección
        match ($this->filtroArticulosModal) {
            'con_ventas' => $query->whereIn('cod_articulo', $codigosConVenta)->whereHas('ventas', fn($q) => $q->where('id_reporte', $this->reporte->id)->where('tienda', $this->tiendaSeleccionada)->where('ventas', '>', 0)),
            'sin_stock' => $query->whereIn('cod_articulo', $codigosConVenta)->whereHas('ventas', fn($q) => $q->where('id_reporte', $this->reporte->id)->where('tienda', $this->tiendaSeleccionada)->where('stock_final', '<=', 0)),
            default => null, // No se aplica filtro adicional
        };


        // Obtener artículos paginados
        $articulos = $query->orderBy('cod_articulo')->paginate(10, ['*'], 'articulosPage');

        // Obtener los códigos de los artículos de la página actual
        $codigosArticulosPagina = $articulos->pluck('cod_articulo');

        // Buscar los registros de 'ventas' correspondientes a esos artículos para el reporte y tienda actual
        $ventasInfo = \App\Models\Venta::where('id_reporte', $this->reporte->id)
            ->where('tienda', $this->tiendaSeleccionada)
            ->whereIn('cod_articulo', $codigosArticulosPagina)
            ->get()
            ->keyBy('cod_articulo');

        // Añadir la información de ventas y stock a cada artículo
        $articulos->getCollection()->transform(function ($articulo) use ($ventasInfo) {
            $articulo->info_venta = $ventasInfo->get($articulo->cod_articulo);
            return $articulo;
        });

        return $articulos;
    }

    /**
     * Obtiene el prefijo de dos letras para una tienda dada.
     *
     * @param string $tienda
     * @return string
     */
    private function getPrefijoTienda(string $tienda): string
    {
        $prefijos = [
            'bello monte' => 'BM',
            'bello pets' => 'BM',
            'cabudare' => 'CB',
            'bello pets' => 'BP',
            'las delicias' => 'DL',
            'delicias' => 'DL',
            'la granja' => 'GR',
            'granja' => 'GR',
            'santa eduvigis' => 'ST',
            'segopets' => 'SG',
            'tejuan' => 'TJ',
            'trinidad' => 'TD',
            'la trinidad' => 'TD',
            'trinitarias' => 'TT',
            'las trinitarias' => 'TT',
            'univida' => 'UV',
            'valle arriba' => 'VA',
            'vidamon' => 'VD',
        ];

        $tiendaNormalizada = strtolower(trim($tienda));
        return $prefijos[$tiendaNormalizada] ?? 'XX'; // 'XX' como prefijo por defecto
    }

    public function render()
    {
        return view('livewire.sugerencia-compra', [
            'itemsOrden' => $this->ordenes,
            'articulosDisponibles' => $this->articulosParaAnadir, // Pasamos la nueva propiedad computada
        ]);
    }
}
