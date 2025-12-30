<?php

namespace App\Livewire;

use App\Models\Costo_articulo;
use Livewire\Component;
use App\Mail\FacturaDevueltaMail;
use App\Models\Venta;
use App\Models\Proveedor;
use App\Models\ProveedorTiendaAssignment;
use App\Models\Reporte;
use App\Models\ReporteProveedorFactura;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class FacturaAdmin extends Component
{
    public $selectedProveedorId;
    public $selectedMonth;
    public $selectedReporteId; // NUEVO: Para filtrar por reporte específico
    public $proveedores;
    public Collection $groupedReports;
    public $reportesDisponibles = []; // NUEVO: Para el select de reportes

    public $showDevolutionModal = false;
    public $devolutionReporteId;
    public $devolutionProveedorId;
    public $devolutionTienda;
    public $devolutionObservation = '';

    public function mount()
    {
        $this->proveedores = Proveedor::all(['id', 'proveedor']);
        // Cargar los reportes disponibles para el filtro
        $this->loadAvailableReports();
        $this->selectedMonth = null;
        $this->loadGroupedReports();
    }

    public function updatedSelectedProveedorId()
    {
        $this->loadGroupedReports();
    }

    public function updatedSelectedMonth()
    {
        $this->loadGroupedReports();
    }

    public function updatedSelectedReporteId()
    {
        $this->loadGroupedReports();
    }

    public function loadAvailableReports()
    {
        $this->reportesDisponibles = Reporte::orderBy('id', 'desc')
            ->get()
            ->map(function ($reporte) {
                return [
                    'id' => $reporte->id,
                    'name' => "Reporte #{$reporte->id} - " .
                              Carbon::parse($reporte->fecha_desde)->format('d/m/Y') . ' al ' .
                              Carbon::parse($reporte->fecha_hasta)->format('d/m/Y')
                ];
            })->toArray();
    }

    private function getConsolidatedStatus(Collection $statuses): string
    {
        $lowerCaseStatuses = $statuses->map(fn($status) => strtolower($status));
        if ($lowerCaseStatuses->every(fn($status) => $status === 'revisado')) return 'Revisado';

        return match (true) {
            $lowerCaseStatuses->every(fn($status) => $status === 'pagado') => 'Pagado',
            $lowerCaseStatuses->every(fn($status) => in_array($status, ['facturado', 'pagado'])) => 'Facturado',
            $lowerCaseStatuses->contains('facturado') => 'Facturado Parcial',
            $lowerCaseStatuses->contains('pendiente') => 'Pendiente',
            $lowerCaseStatuses->contains('devuelto') => 'Devuelto',
            default => 'Desconocido',
        };
    }

    public function loadGroupedReports(): void
{
    $this->groupedReports = collect();

    $query = Venta::query()
        ->where('ventas', '>', 0)
        ->with([
            'articulo:id,cod_articulo,id_proveedor',
            'articulo.proveedor:id,proveedor,rif,descuento', // <-- Se añade 'descuento'
            'reporte:id,fecha_desde,fecha_hasta'
        ]);

    $query->whereHas('articulo.proveedor', function ($q) {
        $q->where('id', '!=', 43);
    });

    if (!empty($this->selectedProveedorId)) {
        $query->whereHas('articulo.proveedor', function ($q) {
            $q->where('id', $this->selectedProveedorId);
        });
    }

    if (!empty($this->selectedMonth)) {
        $query->whereHas('reporte', function ($q) {
            $q->whereMonth('fecha_desde', $this->selectedMonth);
            });
        }

        if (!empty($this->selectedReporteId)) {
            $query->whereHas('reporte', function ($q) {
                $q->where('id', $this->selectedReporteId);
        });
    }

    $ventas = $query->get();

    if ($ventas->isEmpty()) {
        return;
    }

    // --- INICIO: Lógica de filtrado de ventas basada en asignaciones ---
    $allAssignments = ProveedorTiendaAssignment::all()->groupBy('proveedor_id');

    $ventas = $ventas->filter(function ($venta) use ($allAssignments) {
        $proveedorId = $venta->articulo->id_proveedor;
        $assignedTiendas = $allAssignments->get($proveedorId);

        return $assignedTiendas ? $assignedTiendas->pluck('tienda_nombre')->contains($venta->tienda) : true;
    });
    
    if ($ventas->isEmpty()) {
        return;
    }

    $allArticuloCodes = $ventas->pluck('articulo.cod_articulo')->unique()->filter();
    
    // --- MODIFICACIÓN CLAVE: OBTENER HISTORIAL DE COSTOS ---
    // Obtenemos todos los historiales de costos para los artículos relevantes de una sola vez.
    // Esto es más eficiente que hacer una consulta por cada reporte.
    $historicalCostsByArticulo = collect();
    if ($allArticuloCodes->isNotEmpty()) {
        $historicalCostsByArticulo = Costo_articulo::whereIn('cod_articulo', $allArticuloCodes)
            ->orderBy('desde', 'desc') // Ordenamos para que el más reciente esté primero
            ->get()
            ->groupBy('cod_articulo'); // Agrupamos por código de artículo
    }

    $reportIds = $ventas->pluck('id_reporte')->unique();
    $providerIds = $ventas->pluck('articulo.proveedor.id')->unique();

    $invoices = ReporteProveedorFactura::whereIn('id_reporte', $reportIds)
        ->whereIn('id_proveedor', $providerIds)
        ->get()
        ->keyBy(fn ($invoice) => "{$invoice->id_reporte}-{$invoice->id_proveedor}-{$invoice->tienda}");

    // Define el orden personalizado de las tiendas
     $customTiendaOrder = [
        'bello monte',
        'las delicias',
        'la granja',
        'santa eduvigis',
        'segopets',
        'tejuan',
        'trinidad',
        'trinitarias',
        'univida',
        'valle arriba',
        'vidamon'
    ];
    $customTiendaOrder = array_flip($customTiendaOrder);

$grouped = $ventas->groupBy('id_reporte')->map(function ($ventasPorReporte) use ($invoices, $historicalCostsByArticulo, $customTiendaOrder) {
        
            $reporte = $ventasPorReporte->first()->reporte;
        if (!$reporte) return null;

        $reporteFechaDesde = $reporte->fecha_desde;

        return $ventasPorReporte->groupBy(fn ($venta) => $venta->articulo->proveedor->id ?? null)->map(function ($ventasPorProveedor, $proveedorId) use ($reporte, $invoices, $historicalCostsByArticulo, $reporteFechaDesde, $customTiendaOrder) {

            $proveedor = $ventasPorProveedor->first()->articulo->proveedor;
                if (!$proveedor) return null;

                // --- INICIO: OBTENER DESCUENTO ---
                $descuento = $proveedor->descuento ?? 0;
                $factorDescuento = 1 - ($descuento / 100);
                // --- FIN: OBTENER DESCUENTO ---

$tiendasDetails = $ventasPorProveedor->groupBy('tienda')->map(function ($ventasPorTienda, $tienda) use ($proveedorId, $invoices, $historicalCostsByArticulo, $reporteFechaDesde, $factorDescuento, $descuento, $reporte) {                    $subtotalTienda = 0;
                    $montoTotalConDescuento = 0;

                    foreach ($ventasPorTienda as $venta) {
                        $costosDelArticulo = $historicalCostsByArticulo->get($venta->cod_articulo);
                        $costoCorrecto = $costosDelArticulo ? $costosDelArticulo->first(function ($costo) use ($reporteFechaDesde) {
                            return $costo->desde <= $reporteFechaDesde;
                        }) : null;
                        $costoUnitario = $costoCorrecto->costo ?? 0;

                        $costoTotalSinDescuento = ($venta->ventas ?? 0) * $costoUnitario;
                        $subtotalTienda += $costoTotalSinDescuento;
                        // Aplicamos el factor de descuento aquí
                        $montoTotalConDescuento += ($costoTotalSinDescuento * $factorDescuento);
                    }

                    $statuses = $ventasPorTienda->pluck('status')->unique();
                    $statusConsolidado = $this->getConsolidatedStatus($statuses);

                    $invoiceKey = "{$reporte->id}-{$proveedorId}-{$tienda}";
                    $invoice = $invoices->get($invoiceKey);
                    $invoiceExists = (bool)$invoice;
                    $invoicePath = $invoice ? Storage::url($invoice->file_path) : null;

                    return [
                        'tienda_nombre' => $tienda,
                        'subtotal_tienda' => $subtotalTienda,
                        'monto_total_tienda' => $montoTotalConDescuento,
                        'descuento_aplicado_tienda' => $descuento,
                        'status_tienda' => $statusConsolidado,
                        'invoice_exists' => $invoiceExists,
                        'invoice_path' => $invoicePath,
                    ];
                })->values();

                // Ordenar las tiendas de acuerdo al orden personalizado
                $tiendasDetails = $tiendasDetails->sortBy(function($tiendaDetail) use ($customTiendaOrder) {
                    return $customTiendaOrder[mb_strtolower(trim($tiendaDetail['tienda_nombre']), 'UTF-8')] ?? 99;
                });

                // Calcular totales para el proveedor
                $subtotalProveedor = $tiendasDetails->sum('subtotal_tienda'); // Suma de los subtotales de las tiendas

                // Aplicar el descuento al subtotal total del proveedor para obtener el monto final
                $montoTotal = $subtotalProveedor * $factorDescuento;

                $statusesReporte = $tiendasDetails->pluck('status_tienda')->unique();
                $statusConsolidadoReporteProveedor = $this->getConsolidatedStatus($statusesReporte);

                return [
                    'id_reporte' => $reporte->id,
                    'reporte_numero' => $reporte->id,
                    'fecha_desde' => $reporte->fecha_desde ? Carbon::parse($reporte->fecha_desde)->format('d/m/Y') : 'N/A',
                    'fecha_hasta' => $reporte->fecha_hasta ? Carbon::parse($reporte->fecha_hasta)->format('d/m/Y') : 'N/A',
                    'id_proveedor' => $proveedor->id,
                    'proveedor_nombre' => $proveedor->proveedor,
                    'proveedor_rif' => $proveedor->rif,
                    'subtotal_reporte_proveedor' => $subtotalProveedor,
                    'monto_total_reporte_proveedor' => $montoTotal,
                    'descuento_aplicado' => $descuento,
                    'status_reporte_proveedor' => $statusConsolidadoReporteProveedor,
                    'tiendas_details' => $tiendasDetails,
                ];
            })->filter()->values();
})->filter()->flatten(1)->values();

    $this->groupedReports = $grouped;
}


    public function markAsPaidByTienda(int $reporteId, int $proveedorId, string $tienda): void
    {
        $proveedor = Proveedor::find($proveedorId);
        if (!$proveedor) {
            session()->flash('info', 'Proveedor no encontrado.');
            return;
        }

        // --- INICIO: Validación de tienda antes de marcar como pagada ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($tienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }

        $articuloCodes = $proveedor->articulos()->pluck('cod_articulo');
        if ($articuloCodes->isEmpty()) {
            session()->flash('info', 'No se encontraron artículos asociados para la actualización.');
            return;
        }

        $updatedCount = Venta::where('id_reporte', $reporteId)
            ->whereIn('cod_articulo', $articuloCodes)
            ->where('tienda', $tienda)
            ->whereIn('status', ['pendiente', 'facturado', 'devuelto', 'revisado']) 
            ->update(['status' => 'pagado']);

        if ($updatedCount > 0) {
            session()->flash('message', "¡Ventas de la tienda '{$tienda}' marcadas como pagadas! ({$updatedCount} ventas actualizadas).");
        } else {
            session()->flash('info', "No se encontraron ventas pendientes o facturadas para actualizar.");
        }

        $invoice = ReporteProveedorFactura::where('id_reporte', $reporteId)
            ->where('id_proveedor', $proveedorId)
            ->where('tienda', $tienda)
            ->first();
        if ($invoice) {
            $invoice->update(['status' => 'pagado', 'observacion_devolucion' => null]);
        }

        $this->loadGroupedReports();
    }

    public function markAsReviewedByTienda(int $reporteId, int $proveedorId, string $tienda): void
    {
        $proveedor = Proveedor::find($proveedorId);
        if (!$proveedor) {
            session()->flash('info', 'Proveedor no encontrado.');
            return;
        }

        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($tienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }

        $articuloCodes = $proveedor->articulos()->pluck('cod_articulo');
        if ($articuloCodes->isEmpty()) {
            session()->flash('info', 'No se encontraron artículos asociados para la actualización.');
            return;
        }

        $updatedCount = Venta::where('id_reporte', $reporteId)
            ->whereIn('cod_articulo', $articuloCodes)
            ->where('tienda', $tienda)
            ->whereIn('status', ['pendiente', 'facturado', 'devuelto', 'pagado']) // Puede ser revisado en cualquier estado
            ->update(['status' => 'revisado']);
 
        if ($updatedCount > 0) {
            session()->flash('message', "¡Ventas de la tienda '{$tienda}' marcadas como revisadas! ({$updatedCount} ventas actualizadas).");
        } else {
            session()->flash('info', "No se encontraron ventas para actualizar a 'revisado'.");
        }

        ReporteProveedorFactura::updateOrCreate(
            ['id_reporte' => $reporteId, 'id_proveedor' => $proveedorId, 'tienda' => $tienda],
            ['status' => 'revisado', 'observacion_devolucion' => null]
        );

        $this->loadGroupedReports();
    }

    public function openDevolutionModal(int $reporteId, int $proveedorId, string $tienda): void
    {
        $this->devolutionReporteId = $reporteId;
        $this->devolutionProveedorId = $proveedorId;
        $this->devolutionTienda = $tienda;
        $this->reset('devolutionObservation');
        $this->resetValidation();
        $this->showDevolutionModal = true;
    }

    public function closeDevolutionModal(): void
    {
        $this->showDevolutionModal = false;
        $this->reset(['devolutionReporteId', 'devolutionProveedorId', 'devolutionTienda', 'devolutionObservation']);
    }

    public function processDevolution(): void
    {
        $this->validate(
            ['devolutionObservation' => 'required|string|min:10|max:500'],
            ['devolutionObservation.required' => 'La observación es obligatoria.']
        );

        $proveedor = Proveedor::find($this->devolutionProveedorId);
        if (!$proveedor) {
            session()->flash('error', 'Proveedor no encontrado.');
            $this->closeDevolutionModal();
            return;
        }

        // Obtenemos los códigos de artículo asociados al proveedor.
        // Asegúrate de que la relación 'articulos' esté definida en el modelo Proveedor.
        $articuloCodes = $proveedor->articulos()->pluck('cod_articulo');
        \Log::debug('Códigos de artículo del proveedor: ' . json_encode($articuloCodes));
        
        // --- INICIO: LOGS DE DEPURACIÓN ADICIONALES ---
        \Log::debug('Buscando ventas para devolver con los siguientes parámetros:');
        \Log::debug('Reporte ID: ' . $this->devolutionReporteId);
        \Log::debug('Tienda: ' . $this->devolutionTienda);
        \Log::debug('Estados permitidos: pendiente, facturado, revisado');
        // --- FIN: LOGS DE DEPURACIÓN ADICIONALES ---

        // Obtenemos las ventas para actualizarlas individualmente y disparar el observer
        $ventasParaDevolver = Venta::where('id_reporte', $this->devolutionReporteId)
            ->whereIn('cod_articulo', $articuloCodes)
            ->where('tienda', $this->devolutionTienda)
            ->whereIn('status', ['pendiente', 'facturado', 'revisado']) // Solo devolvemos lo que no esté ya pagado o devuelto
            ->get();

        if ($ventasParaDevolver->isNotEmpty()) {
            \Log::debug('Se encontraron ' . $ventasParaDevolver->count() . ' ventas para devolver. Procediendo a actualizar y enviar correo.');
            // Actualizamos el estado de las ventas a 'devuelto'
            Venta::whereIn('id', $ventasParaDevolver->pluck('id'))->update([
                'status' => 'devuelto',
                'observacion_devolucion' => $this->devolutionObservation,
            ]);

            // Si el proveedor tiene un email, procedemos a notificarle
            if ($proveedor && $proveedor->correo) {
                $reporte = Reporte::find($this->devolutionReporteId);
                \Log::debug('Intentando enviar correo a: ' . $proveedor->correo);
                \Log::debug('Datos del reporte para el correo: ' . json_encode($reporte));

                $datosCorreo = [
                    'proveedorNombre' => $proveedor->proveedor, // Usamos el nombre del proveedor desde el modelo
                    'reporteId' => $reporte->id ?? 'N/A',
                    'fechaDesde' => $reporte ? Carbon::parse($reporte->fecha_desde)->format('d/m/Y') : 'N/A',
                    'fechaHasta' => $reporte ? Carbon::parse($reporte->fecha_hasta)->format('d/m/Y') : 'N/A',
                    'tiendaNombre' => $this->devolutionTienda,
                    'observacion' => $this->devolutionObservation,
                ];

                try {
                    // CAMBIO: Usamos send() para enviar el correo de forma síncrona y facilitar la depuración.
                    // Si esto funciona, podemos volver a queue() y asegurarnos de que el worker de colas esté activo.
                    Mail::to($proveedor->correo)->send(new FacturaDevueltaMail(
                        $datosCorreo['proveedorNombre'],
                        $datosCorreo['reporteId'],
                        $datosCorreo['fechaDesde'],
                        $datosCorreo['fechaHasta'],
                        $datosCorreo['tiendaNombre'],
                        $datosCorreo['observacion']
                    ));
                    \Log::info('Correo de devolución enviado exitosamente para el proveedor: ' . $proveedor->correo);

                    session()->flash('message', "Factura de la tienda marcada como correcta. Se envió un correo de notificación al proveedor.");
                } catch (\Exception $e) {
                    \Log::error('Error al encolar correo de devolución: ' . $e->getMessage());
                    session()->flash('error', 'ERROR AL ENVIAR CORREO: ' . $e->getMessage());
                }
            } else {
                \Log::warning('No se envió el correo porque el proveedor ID ' . $proveedor->id . ' (' . $proveedor->proveedor . ') no tiene un email registrado.');
                session()->flash('info', "La devolución se procesó, pero no se pudo enviar el correo porque el proveedor no tiene un email registrado.");
            }
        } else {
            \Log::debug('No se encontraron ventas que coincidan con los criterios para la devolución.');
            session()->flash('info', "No se encontraron ventas para devolver en la tienda '{$this->devolutionTienda}'.");
            $this->closeDevolutionModal();
            return;
        }

        // Creamos o actualizamos el registro de la factura para reflejar la devolución
        ReporteProveedorFactura::updateOrCreate(
            [
                'id_reporte' => $this->devolutionReporteId,
                'id_proveedor' => $this->devolutionProveedorId,
                'tienda' => $this->devolutionTienda,
            ],
            [
                'status' => 'devuelto',
                'observacion_devolucion' => $this->devolutionObservation,
            ]
        );

        $this->closeDevolutionModal();
        $this->loadGroupedReports();
    }

    public function viewDetails($reporteId, $proveedorId)
    {
        return redirect()->route('detalle.facturas', ['reporte' => $reporteId, 'proveedor' => $proveedorId]);
    }

    public function viewSales($reporteId, $proveedorId)
    {
        return redirect()->route('ver-ventas', ['reporte' => $reporteId, 'proveedor' => $proveedorId]);
    }

    public function downloadInvoice(int $reporteId, int $proveedorId, string $tienda)
    {
        $invoice = ReporteProveedorFactura::where('id_reporte', $reporteId)
            ->where('id_proveedor', $proveedorId)
            ->where('tienda', $tienda)
            ->first();

        if ($invoice && Storage::disk('public')->exists($invoice->file_path)) {
            return Storage::disk('public')->download($invoice->file_path, $invoice->file_name);
        }

        session()->flash('error', 'No se encontró la factura para descargar o el archivo no existe.');
        return null;
    }

    public function viewInvoiceByTienda(int $reporteId, int $proveedorId, string $tienda)
    {
        return $this->downloadInvoice($reporteId, $proveedorId, $tienda);
    }

    public function render()
    {
        return view('livewire.factura-admin');
    }
}
