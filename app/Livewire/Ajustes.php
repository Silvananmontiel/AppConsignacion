<?php

namespace App\Livewire;

use App\Models\Proveedor;
use App\Models\Reporte;
use App\Models\Venta;
use App\Models\Movimiento;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class Ajustes extends Component
{
    use WithPagination;

    public Reporte $reporte;
    public $proveedores = [];
    public $tiendas = [];

    public $filtroProveedor = '';
    public $filtroTienda = '';
    public $filtroMovimientos = 'Todos los Productos';

    // Propiedades para almacenar los totales de las columnas
    public $totalStockInicial = 0;
    public $totalCompras = 0;
    public $totalEntradas = 0;
    public $totalVentas = 0;
    public $totalSalidas = 0;
    public $totalStockFinal = 0;

    // Propiedades para controlar el modal de edición
    public bool $showEditModal = false;
    public ?Venta $editingVenta = null;
    public array $editingVentaData = [];
    public array $movimientos = [];

    // Reglas de validación para los campos editables del modal
    protected $rules = [
        'editingVentaData.stock_inicial' => 'required|numeric|min:0',
        'editingVentaData.compras' => 'required|numeric|min:0',
        'editingVentaData.entradas' => 'required|numeric|min:0',
        'editingVentaData.ventas' => 'required|numeric|min:0',
        'editingVentaData.salidas' => 'required|numeric|min:0',
        'editingVentaData.stock_final' => 'required|numeric|min:0',
        'editingVentaData.observacion' => 'nullable|string|max:500',
        'editingVentaData.observacion' => 'required',

    ];

    /**
     * Se ejecuta al inicializar el componente.
     */
    public function mount(Reporte $reporte)
    {
        $this->reporte = $reporte;
        $this->proveedores = Proveedor::orderBy('proveedor')->get()->map(function ($proveedor) {
            return [
                'id' => $proveedor->id,
                'name' => $proveedor->proveedor ?? 'Proveedor Desconocido',
            ];
        })->toArray();
        $this->tiendas = Venta::where('id_reporte', $this->reporte->id)
                             ->distinct()
                             ->pluck('tienda')
                             ->map(function ($tienda) {
                                 return ['id' => $tienda, 'name' => $tienda];
                             })
                             ->toArray();
    }

    /**
     * Abre el modal de edición y carga los datos de la venta seleccionada.
     *
     * @param int $ventaId El ID de la venta a editar.
     */
    public function editVenta(int $ventaId)
    {
        $this->editingVenta = Venta::with('articulo.proveedor')->find($ventaId);

        if ($this->editingVenta) {
            $this->editingVentaData = $this->editingVenta->only([
                'stock_inicial', 'compras', 'entradas', 'ventas', 'salidas', 'stock_final'
            ]);

            $query = Movimiento::where('cod_articulo', $this->editingVenta->cod_articulo)
                ->where('tienda', $this->editingVenta->tienda)
                ->where('id_reporte', $this->reporte->id);

            // Filtrar tipos de movimiento según entradas o salidas
            if ($this->editingVenta->entradas > 0) {
                $query->where('tipo_operacion', 'Ajue');
            } elseif ($this->editingVenta->salidas > 0) {
                $query->whereIn('tipo_operacion', ['Ajus', 'Dprov']);
            }

            $this->movimientos = $query->get()->toArray();
            $this->showEditModal = true;
        } else {
            session()->flash('message', 'Venta no encontrada.');
        }
    }

    /**
     * Guarda los cambios realizados en la venta desde el modal.
     */
    public function saveVenta()
    {
        $this->validate();

        if ($this->editingVenta) {
            $ventaUpdateData = $this->editingVentaData;
            $observacion = $ventaUpdateData['observacion'] ?? null;
            unset($ventaUpdateData['observacion']);

            DB::table('historial')->insert([
                'id_venta' => $this->editingVenta->id,
                'reporte_id' => $this->editingVenta->id_reporte,
                'tienda' => $this->editingVenta->tienda,
                'cod_articulo' => $this->editingVenta->cod_articulo,
                'stock_inicial_anterior' => $this->editingVenta->getOriginal('stock_inicial'),
                'compras_anterior' => $this->editingVenta->getOriginal('compras'),
                'entradas_anterior' => $this->editingVenta->getOriginal('entradas'),
                'ventas_anterior' => $this->editingVenta->getOriginal('ventas'),
                'salidas_anterior' => $this->editingVenta->getOriginal('salidas'),
                'stock_final_anterior' => $this->editingVenta->stock_final,
                'observacion' => $observacion,
                'fecha_ajuste' => now(),
            ]);

            $this->editingVenta->update($ventaUpdateData);
            session()->flash('message', 'Venta actualizada exitosamente.');
            $this->resetPage();
            $this->closeEditModal();
        }
    }

    /**
     * Cierra el modal de edición y reinicia las propiedades relacionadas.
     */
    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->editingVenta = null;
        $this->editingVentaData = [];
        $this->movimientos = [];
    }

    /**
     * Se ejecuta cuando se actualiza el filtro de movimientos y resetea la paginación.
     */
    public function updatedFiltroMovimientos()
    {
        $this->resetPage();
    }

    /**
     * Renderiza la vista del componente.
     */
    public function render()
    {
        $ventas = new LengthAwarePaginator([], 0, 100);
        $showPlaceholder = true;

        if ($this->filtroProveedor) {
            // Es más eficiente obtener primero los códigos de artículo del proveedor
            // y luego usar `whereIn` en lugar de `whereHas`.
            $articuloCodesDelProveedor = Proveedor::find($this->filtroProveedor)
                                                  ->articulos()
                                                  ->pluck('cod_articulo');

            if ($articuloCodesDelProveedor->isEmpty()) {
                // Si el proveedor no tiene artículos, no hay nada que mostrar.
                $this->resetTotals();
                $ventas = new LengthAwarePaginator([], 0, 100);
                $showPlaceholder = false;
            } else {
                $query = Venta::query()
                    ->with(['articulo.proveedor'])
                    ->where('id_reporte', $this->reporte->id)
                    ->whereIn('cod_articulo', $articuloCodesDelProveedor);

                if ($this->filtroTienda) {
                    $query->where('tienda', $this->filtroTienda);
                }

                if ($this->filtroMovimientos === 'Movimientos') {
                    $query->where(function ($q) {
                        $q->where('entradas', '>', 0)
                          ->orWhere('salidas', '>', 0)
                          ->orWhere('compras', '>', 0)
                          ->orWhere('ventas', '>', 0);
                    });
                }

                $totals = (clone $query)->select(
                    DB::raw('SUM(stock_inicial) as total_stock_inicial'),
                    DB::raw('SUM(compras) as total_compras'),
                    DB::raw('SUM(entradas) as total_entradas'),
                    DB::raw('SUM(ventas) as total_ventas'),
                    DB::raw('SUM(salidas) as total_salidas'),
                    DB::raw('SUM(stock_final) as total_stock_final')
                )->first();

                $this->totalStockInicial = $totals->total_stock_inicial ?? 0;
                $this->totalCompras = $totals->total_compras ?? 0;
                $this->totalEntradas = $totals->total_entradas ?? 0;
                $this->totalVentas = $totals->total_ventas ?? 0;
                $this->totalSalidas = $totals->total_salidas ?? 0;
                $this->totalStockFinal = $totals->total_stock_final ?? 0;

                $ventas = $query->paginate(100);
                $showPlaceholder = false;
            }
        } else {
            $this->resetTotals();
        }

        return view('livewire.ajustes', [
            'ventas' => $ventas,
            'showPlaceholder' => $showPlaceholder,
        ])->layout('components.layouts.app');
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
}
