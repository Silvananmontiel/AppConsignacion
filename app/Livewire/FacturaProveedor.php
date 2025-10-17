<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Venta;
use App\Models\Proveedor;
use App\Models\Reporte; // Ensure Reporte model is imported
use App\Models\Articulo;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role; // Import Role model if not already

class FacturaProveedor extends Component
{
    public ?Proveedor $proveedor = null;
    public Collection $reports;
    public $selectedProveedorId;

    protected $listeners = ['ventasUpdated' => 'loadReports'];

    public function mount()
    {
        $user = Auth::user();

        // Security check: ensure user has 'proveedor' role and a proveedor_id
        if (!$user || !$user->hasRole('proveedor') || !$user->proveedor_id) {
            session()->flash('error', 'Acceso no autorizado o no se encontró un proveedor asociado a su cuenta.');
            $this->reports = collect();
            return;
        }

        $this->selectedProveedorId = $user->proveedor_id;
        $this->proveedor = Proveedor::find($this->selectedProveedorId);

        if (!$this->proveedor) {
            session()->flash('error', 'El proveedor asociado a su cuenta no fue encontrado en el sistema.');
            $this->reports = collect();
            return;
        }

        $this->reports = collect();
        $this->loadReports(); // Carga inicial
    }

    public function loadReports()
    {
        if (empty($this->selectedProveedorId) || !$this->proveedor) {
            $this->reports = collect();
            return;
        }

        $proveedor = $this->proveedor;

        if (!$proveedor) {
            $this->reports = collect();
            return;
        }

        $articuloCodes = $proveedor->articulos->pluck('cod_articulo');

        if ($articuloCodes->isEmpty()) {
            $this->reports = collect();
            return;
        }

        $reporteIds = Venta::whereIn('cod_articulo', $articuloCodes)
                            ->pluck('id_reporte')
                            ->unique();

        if ($reporteIds->isEmpty()) {
            $this->reports = collect();
            return;
        }

        // --- MODIFICACIÓN CLAVE AQUÍ ---
        // Filtrar los reportes para el rol 'proveedor' para que solo vean los que tienen 'is_public' = true
        $reportsData = Reporte::whereIn('id', $reporteIds)
                               ->where('is_public', true) // Only show public reports
                               ->get();

        // MODIFICACIÓN CLAVE: Calcular el status consolidado para cada reporte
        $this->reports = $reportsData->map(function ($report) use ($articuloCodes, $proveedor) {
            $salesStatuses = Venta::where('id_reporte', $report->id)
                                    ->whereIn('cod_articulo', $articuloCodes)
                                    ->pluck('status');

            // --- INICIO: OBTENER DESCUENTO ---
            // Aunque no mostramos montos aquí, es bueno tener la lógica por si se añade en el futuro
            // y para mantener consistencia.
            $descuento = $proveedor->descuento ?? 0;
            // --- FIN: OBTENER DESCUENTO ---

            $reportStatus = 'Sin Ventas';

            if ($salesStatuses->isNotEmpty()) {
                $reportStatus = $this->getConsolidatedStatus($salesStatuses);
            }

            return [
                'id_reporte' => $report->id, // Usar el ID real del reporte
                'fecha_desde' => $report->fecha_desde ? Carbon::parse($report->fecha_desde)->format('d/m/Y') : 'N/A',
                'fecha_hasta' => $report->fecha_hasta ? Carbon::parse($report->fecha_hasta)->format('d/m/Y') : 'N/A',
                'status' => $reportStatus, // Añadir el status calculado al array
                'descuento' => $descuento, // Pasamos el descuento por si se necesita en la vista
                'is_public' => $report->is_public, // Include public status
            ];
        })->values();
    }

    private function getConsolidatedStatus(Collection $statuses): string
    {
        $lowerCaseStatuses = $statuses->map(fn($status) => strtolower($status));

        return match (true) {
            $lowerCaseStatuses->contains('devuelto') => 'Devuelto',
            $lowerCaseStatuses->every(fn($status) => $status === 'pagado') => 'Pagado',
            $lowerCaseStatuses->every(fn($status) => in_array($status, ['facturado', 'pagado'])) => 'Facturado',
            $lowerCaseStatuses->contains('facturado') => 'Facturado Parcial',
            $lowerCaseStatuses->contains('pendiente') => 'Pendiente',
            default => 'Desconocido',
        };
    }

    /**
     * Redirige a la vista DetalleFacturas con el ID del reporte Y el ID del proveedor.
     *
     * @param int $reporteId El ID del reporte seleccionado.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function redirectToDetalleFacturas($reporteId)
    {
        if (empty($this->selectedProveedorId)) {
            session()->flash('message', 'Por favor, selecciona un proveedor antes de ver los detalles del reporte.');
            return;
        }
        return redirect()->route('detalle.facturas', [
            'reporte' => $reporteId,
            'proveedor' => $this->selectedProveedorId
        ]);
    }

    /**
     * Redirige a la vista VerVentas con el ID del reporte y el ID del proveedor.
     *
     * @param int $reporteId El ID del reporte seleccionado.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function redirectToVerVentas($reporteId)
    {
        if (empty($this->selectedProveedorId)) {
            session()->flash('message', 'Por favor, selecciona un proveedor antes de ver las ventas.');
            return;
        }
        return redirect()->route('ver-ventas', [
            'reporte' => $reporteId,
            'proveedor' => $this->selectedProveedorId
        ]);
    }

    public function render()
    {
        return view('livewire.factura-proveedor');
    }
}