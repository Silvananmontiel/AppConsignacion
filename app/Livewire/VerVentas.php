<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Venta;
use App\Models\Reporte;
use App\Models\Proveedor;
use App\Models\Costo_articulo;
use App\Models\ProveedorTiendaAssignment;
use App\Models\ReporteProveedorFactura;
use Illuminate\Support\Collection;
use Livewire\WithFileUploads;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log; // Importar la fachada Log

class VerVentas extends Component
{
    use WithFileUploads;

    public $reporteId;
    public $proveedorId;
    public $reporte;
    public $proveedor;
    public $ventasConCostos; // Colección para almacenar ventas de la tienda seleccionada
    public $totalGeneral = 0; // Total general para la tienda seleccionada
    public $subTotalGeneral = 0; // NUEVO: Total sin descuento
    public $descuentoProveedor = 0; // NUEVO: Para almacenar el descuento del proveedor

    public $showUploadModal = false;
    public $invoiceFile;
    public $fileTypeSelection = 'pdf';

    // Propiedades para controlar la existencia y el estado de la factura de la tienda
    public $invoiceExists = false;
    public $invoicePath = '';
    public $invoiceStatus = 'Pendiente'; // Estado de la factura adjunta (ReporteProveedorFactura)
    public $invoiceDevolutionObservation = ''; // Observación de la devolución de la factura adjunta
    public $invoiceUploadTimestamp = null; // NUEVO: Para la fecha de carga de la factura

    // NUEVO: Estado consolidado de las ventas de la tienda
    public $consolidatedSalesStatus = 'N/A';
    // NUEVO: Observación de devolución para mostrar en la parte superior, tomada de la primera venta devuelta
    public $displayDevolutionObservation = '';

    // Propiedades para filtrar por tienda
    public $selectedTienda = ''; // Almacena la tienda seleccionada
    public $tiendas = [];        // Lista de tiendas disponibles para el filtro

    // --- NUEVAS PROPIEDADES PARA EL MODAL DE DEVOLUCIÓN ---
    public bool $showDevolutionModal = false;
    public string $devolutionObservation = '';

    public function mount($reporte, $proveedor)
    {
        $this->reporteId = $reporte;
        $this->proveedorId = $proveedor;
        $this->reporte = Reporte::find($reporte);
        $this->proveedor = Proveedor::find($proveedor);

        $this->loadAvailableTiendas();

        // Seleccionar la primera tienda disponible por defecto si existe
        if ($this->tiendas->isNotEmpty()) {
            $this->selectedTienda = $this->tiendas->first()['id'];
        }

        // Cargar ventas y estado de factura para la tienda seleccionada inicialmente
        $this->loadVentas();
        $this->checkInvoiceStatus();
        $this->calculateConsolidatedSalesStatus(); // Calcular el estado consolidado al montar
    }

    /**
     * Carga las tiendas únicas asociadas a las ventas de este reporte y proveedor.
     * Incluye la lógica de filtrado por proveedor.
     */
    public function loadAvailableTiendas()
    {
        $articuloCodesDelProveedor = $this->proveedor->articulos->pluck('cod_articulo');

        if ($articuloCodesDelProveedor->isEmpty()) {
            $this->tiendas = collect();
            return;
        }

        $query = Venta::where('id_reporte', $this->reporteId)
                        ->whereIn('cod_articulo', $articuloCodesDelProveedor)
                        ->distinct('tienda');

        // --- INICIO: Lógica de filtrado de tiendas basada en asignaciones ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty()) {
            $query->whereIn('tienda', $assignedTiendas);
        }

        $this->tiendas = $query->pluck('tienda')
                               ->map(fn($tienda) => ['id' => $tienda, 'name' => $tienda])
                               ->sortBy('name')
                               ->values();
    }

    /**
     * Se ejecuta cuando cambia la tienda seleccionada.
     * Recarga las ventas y el estado de la factura para la nueva tienda.
     */
    public function updatedSelectedTienda()
    {
        Log::info('updatedSelectedTienda called. New tienda: ' . $this->selectedTienda);
        $this->loadVentas();
        $this->checkInvoiceStatus();
        $this->calculateConsolidatedSalesStatus(); // Recalcular al cambiar la tienda
    }

    /**
     * Carga las ventas filtradas por reporte, proveedor, la tienda seleccionada y
     * la lógica de filtrado por proveedor.
     */
    public function loadVentas()
    {
        $this->ventasConCostos = collect();
        $this->totalGeneral = 0;
        $this->subTotalGeneral = 0;
        $this->descuentoProveedor = 0;

        if (!$this->reporte || !$this->proveedor || empty($this->selectedTienda)) {
            return;
        }

        $articuloCodesDelProveedor = $this->proveedor->articulos->pluck('cod_articulo');

        if ($articuloCodesDelProveedor->isEmpty()) {
            return;
        }

        $query = Venta::where('id_reporte', $this->reporteId)
                       ->whereIn('cod_articulo', $articuloCodesDelProveedor)
                       ->where('tienda', $this->selectedTienda)
                       ->where('ventas', '>', 0)
                       ->with('articulo'); // Aseguramos que el artículo se carga
        
        // --- INICIO: Lógica de filtrado de ventas basada en asignaciones ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty()) {
            $query->whereIn('tienda', $assignedTiendas);
        }

        $ventas = $query->get();

        // --- MODIFICACIÓN CLAVE ---
        // Obtenemos la fecha de inicio del reporte para buscar los costos correctos.
        $reporteFechaDesde = $this->reporte->fecha_desde;

        $costosArticulos = Costo_articulo::whereIn('cod_articulo', $articuloCodesDelProveedor)
                                         // Filtramos para obtener solo los costos vigentes en la fecha del reporte.
                                         ->where('desde', '<=', $reporteFechaDesde)
                                         ->orderBy('desde', 'desc') // Ordenamos para que el más reciente quede primero.
                                         ->get()
                                         ->unique('cod_articulo') // Tomamos el más reciente que cumple la condición.
                                         ->keyBy('cod_articulo');

        // --- INICIO: OBTENER DESCUENTO ---
        $this->descuentoProveedor = $this->proveedor->descuento ?? 0;
        $factorDescuento = 1 - ($this->descuentoProveedor / 100);
        // --- FIN: OBTENER DESCUENTO ---

        foreach ($ventas as $venta) {
            $costoUnitario = 0;
            if ($costosArticulos->has($venta->cod_articulo)) {
                $costoUnitario = $costosArticulos->get($venta->cod_articulo)->costo;
            }

            // Calcular monto sin descuento
            $costoTotalSinDescuento = ($venta->ventas * $costoUnitario);
            // Calcular monto con descuento
            $costoTotalConDescuento = $costoTotalSinDescuento * $factorDescuento;

            $this->subTotalGeneral += $costoTotalSinDescuento;
            $this->totalGeneral += $costoTotalConDescuento;

            $this->ventasConCostos->push([
                'id' => $venta->id,
                'cod_articulo' => $venta->cod_articulo,
                'articulo_descripcion' => $venta->articulo ? $venta->articulo->descripcion : 'N/A',
                'ventas' => $venta->ventas,
                'costo_unitario' => $costoUnitario,
                'costo_total_articulo' => $costoTotalConDescuento,
                'status' => $venta->status,
                'observacion_devolucion' => $venta->observacion_devolucion ?? null,
            ]);
        }
    }

    // El resto de los métodos como getConsolidatedStatus, calculateConsolidatedSalesStatus,
    // checkInvoiceStatus, etc., ya no necesitan cambios adicionales porque operan sobre los
    // datos filtrados o ya usan la tienda seleccionada.

    private function getConsolidatedStatus(Collection $statuses): string
    {
        $lowerCaseStatuses = $statuses->map(fn($status) => strtolower($status));

        return match (true) {
            $lowerCaseStatuses->every(fn($status) => $status === 'pagado') => 'Pagado',
            $lowerCaseStatuses->every(fn($status) => in_array($status, ['facturado', 'pagado'])) => 'Facturado',
            $lowerCaseStatuses->contains('facturado') => 'Facturado Parcial',
            $lowerCaseStatuses->contains('devuelto') => 'Devuelto',
            $lowerCaseStatuses->contains('pendiente') => 'Pendiente',
            default => 'Desconocido',
        };
    }

    private function calculateConsolidatedSalesStatus(): void
    {
        if (empty($this->selectedTienda)) {
            $this->consolidatedSalesStatus = 'N/A';
            $this->displayDevolutionObservation = '';
            return;
        }

        $articuloCodesDelProveedor = $this->proveedor->articulos->pluck('cod_articulo');
        if ($articuloCodesDelProveedor->isEmpty()) {
            $this->consolidatedSalesStatus = 'N/A';
            $this->displayDevolutionObservation = '';
            return;
        }
        
        $query = Venta::where('id_reporte', $this->reporteId)
                      ->whereIn('cod_articulo', $articuloCodesDelProveedor)
                      ->where('tienda', $this->selectedTienda);
        
        // --- INICIO: Lógica de filtrado de estado basada en asignaciones ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty()) {
            $query->whereIn('tienda', $assignedTiendas);
        }
        
        $sales = $query->get();

        $salesStatuses = $sales->pluck('status')->unique();

        $this->consolidatedSalesStatus = $this->getConsolidatedStatus($salesStatuses);
        Log::info('calculateConsolidatedSalesStatus: Consolidated Sales Status for ' . $this->selectedTienda . ': ' . $this->consolidatedSalesStatus);

        if ($this->consolidatedSalesStatus === 'Devuelto') {
            $firstDevolucionVenta = $sales->where('status', 'devuelto')
                                          ->whereNotNull('observacion_devolucion')
                                          ->where('observacion_devolucion', '!=', '')
                                          ->first();
            $this->displayDevolutionObservation = $firstDevolucionVenta->observacion_devolucion ?? '';
            Log::info('calculateConsolidatedSalesStatus: Found displayDevolutionObservation: ' . $this->displayDevolutionObservation);
        } else {
            $this->displayDevolutionObservation = '';
        }
    }


    public function checkInvoiceStatus()
    {
        if (empty($this->selectedTienda)) {
            $this->invoiceExists = false;
            $this->invoicePath = '';
            $this->invoiceStatus = 'Pendiente';
            $this->invoiceDevolutionObservation = '';
            $this->invoiceUploadTimestamp = null; // Reiniciar si no hay tienda
            Log::info('checkInvoiceStatus: No tienda seleccionada. Status: ' . $this->invoiceStatus);
            return;
        }

        $existingInvoice = ReporteProveedorFactura::where('id_reporte', $this->reporteId)
                                                 ->where('id_proveedor', $this->proveedorId)
                                                 ->where('tienda', $this->selectedTienda)
                                                 ->first();

        // --- INICIO: Verificación de si la tienda es válida según las reglas ---
        // --- INICIO: Verificación de si la tienda es válida según las asignaciones ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($this->selectedTienda)) {
            $existingInvoice = null; // Si hay asignaciones y la tienda no está, no hay factura válida.
        }

        if ($existingInvoice) {
            $this->invoiceExists = true;
            $this->invoicePath = Storage::url($existingInvoice->file_path);
            $this->invoiceStatus = $existingInvoice->status;
            $this->invoiceDevolutionObservation = $existingInvoice->observacion_devolucion ?? '';
            $this->invoiceUploadTimestamp = $existingInvoice->updated_at; // Asignar la fecha de actualización
            Log::info('checkInvoiceStatus: Factura encontrada. Status: ' . $this->invoiceStatus . ', Path: ' . $this->invoicePath . ', Obs: ' . $this->invoiceDevolutionObservation);
        } else {
            $this->invoiceExists = false;
            $this->invoicePath = '';
            $this->invoiceStatus = 'Pendiente';
            $this->invoiceDevolutionObservation = '';
            $this->invoiceUploadTimestamp = null; // Reiniciar si no hay factura
            Log::info('checkInvoiceStatus: No se encontró factura. Status: ' . $this->invoiceStatus);
        }
    }

    public function openUploadModal(string $type)
    {
        if (empty($this->selectedTienda)) {
            session()->flash('error', 'Por favor, selecciona una tienda antes de adjuntar una factura.');
            return;
        }
        
        // --- INICIO: Verificación de si la tienda es válida antes de abrir el modal ---
        // --- INICIO: Verificación de si la tienda es válida según asignaciones ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($this->selectedTienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }

        $this->resetValidation();
        $this->reset(['invoiceFile']);
        $this->fileTypeSelection = $type;
        $this->showUploadModal = true;
        Log::info('openUploadModal: Abriendo modal para tipo ' . $type . ' para tienda: ' . $this->selectedTienda);
    }

    public function closeUploadModal()
    {
        $this->showUploadModal = false;
        $this->reset(['invoiceFile', 'fileTypeSelection']);
        Log::info('closeUploadModal: Cerrando modal de subida.');
    }

    /**
     * Valida el archivo en tiempo real cuando el usuario lo selecciona.
     * Esto previene que el componente se re-renderice y pierda el archivo temporal.
     */
    public function updatedInvoiceFile()
    {
        $rules = [
            'invoiceFile' => $this->fileTypeSelection === 'pdf'
                ? [
                    'required',
                    'mimes:pdf',
                    'max:5120' // 5MB
                ]
                : ['required', 'image', 'max:10240'], // 10MB
            'fileTypeSelection' => 'required|in:pdf,image',
        ];

        $this->validate($rules);
    }
    

    public function uploadInvoice()
    {
        if (empty($this->selectedTienda)) {
            session()->flash('error', 'No se puede subir la factura sin una tienda seleccionada.');
            return;
        }

        // --- INICIO: Validación de tienda antes de subir la factura ---
        // --- INICIO: Validación de tienda antes de subir ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($this->selectedTienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }

        $this->validate(['invoiceFile' => 'required']);

        try {
            // Reemplazar espacios y caracteres no deseados para crear un nombre de directorio seguro
            $safeTiendaName = preg_replace('/[^A-Za-z0-9\-]/', '_', $this->selectedTienda);
            $directory = 'invoices/proveedor_' . $this->proveedorId . '/reporte_' . $this->reporteId . '/tienda_' . $safeTiendaName;
            $fileName = $this->invoiceFile->getClientOriginalName();
            $fileExtension = $this->invoiceFile->getClientOriginalExtension();

            $existingInvoice = ReporteProveedorFactura::where('id_reporte', $this->reporteId)
                                                     ->where('id_proveedor', $this->proveedorId)
                                                     ->where('tienda', $this->selectedTienda)
                                                     ->first();

            $filePath = $this->invoiceFile->store($directory, 'public');

            $message = '';

            if ($existingInvoice) {
                if (Storage::disk('public')->exists($existingInvoice->file_path)) {
                    Storage::disk('public')->delete($existingInvoice->file_path);
                }

                $existingInvoice->update([
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'file_type' => $fileExtension,
                    'status' => 'facturado',
                    'observacion_devolucion' => null,
                ]);
                $message = 'Factura existente actualizada y estado a "Facturado" exitosamente para la tienda ' . $this->selectedTienda . '.';
                Log::info('uploadInvoice: Factura existente actualizada. Nuevo status: facturado');
            } else {
                ReporteProveedorFactura::create([
                    'id_reporte' => $this->reporteId,
                    'id_proveedor' => $this->proveedorId,
                    'tienda' => $this->selectedTienda,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'file_type' => $fileExtension,
                    'status' => 'facturado',
                ]);
                $message = 'Factura adjuntada exitosamente para la tienda ' . $this->selectedTienda . '.';
                Log::info('uploadInvoice: Nueva factura creada. Status: facturado');
            }

            $articuloCodesDelProveedor = $this->proveedor->articulos->pluck('cod_articulo');

            Venta::where('id_reporte', $this->reporteId)
                 ->whereIn('cod_articulo', $articuloCodesDelProveedor)
                 ->where('tienda', $this->selectedTienda)
                 ->whereNotIn('status', ['pagado'])
                 ->update(['status' => 'facturado', 'observacion_devolucion' => null]);

            session()->flash('message', $message);

            $this->closeUploadModal();
            $this->loadVentas();
            $this->checkInvoiceStatus();
            $this->calculateConsolidatedSalesStatus();
        } catch (\Exception $e) {
            session()->flash('error', 'Hubo un error al subir la factura: ' . $e->getMessage());
            Log::error('Error al subir factura en VerVentas: ' . $e->getMessage(), [
                'reporte_id' => $this->reporteId,
                'proveedor_id' => $this->proveedorId,
                'tienda' => $this->selectedTienda,
                'file_name' => $this->invoiceFile ? $this->invoiceFile->getClientOriginalName() : 'N/A',
                'exception' => $e
            ]);
        }
    }

    public function viewInvoice()
    {
        if ($this->invoicePath) {
            Log::info('viewInvoice: Redirigiendo a factura: ' . $this->invoicePath);
            return redirect()->to($this->invoicePath);
        } else {
            session()->flash('error', 'No hay factura para ver para la tienda ' . $this->selectedTienda . '.');
            Log::warning('viewInvoice: Intento de ver factura sin path para tienda: ' . $this->selectedTienda);
        }
    }

    public function markAsPaidByTienda(string $tienda): void
    {
        $proveedor = Proveedor::find($this->proveedorId);
        if (!$proveedor) {
            session()->flash('info', 'Proveedor no encontrado.');
            return;
        }

        // --- INICIO: Validación de tienda antes de marcar como pagada ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($tienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }

        $articuloCodes = $proveedor->articulos()->pluck('cod_articulo');
        if ($articuloCodes->isEmpty()) {
            session()->flash('info', 'No se encontraron artículos asociados para la actualización.');
            return;
        }

        $updatedCount = Venta::where('id_reporte', $this->reporteId)
            ->whereIn('cod_articulo', $articuloCodes)
            ->where('tienda', $tienda)
            ->whereIn('status', ['pendiente', 'facturado', 'devuelto'])
            ->update(['status' => 'pagado', 'observacion_devolucion' => null]);

        if ($updatedCount > 0) {
            session()->flash('message', "¡Ventas de la tienda '{$tienda}' marcadas como pagadas! ({$updatedCount} ventas actualizadas).");
        } else {
            session()->flash('info', "No se encontraron ventas pendientes o facturadas para actualizar.");
        }

        $invoice = ReporteProveedorFactura::where('id_reporte', $this->reporteId)
            ->where('id_proveedor', $this->proveedorId)
            ->where('tienda', $tienda)
            ->first();
        if ($invoice) {
            $invoice->update(['status' => 'pagado', 'observacion_devolucion' => null]);
        }

        $this->loadVentas();
        $this->checkInvoiceStatus();
        $this->calculateConsolidatedSalesStatus();
    }

    public function markAsDevueltoByTienda(string $tienda, string $observation = ''): void
    {
        Log::info('markAsDevueltoByTienda called for tienda: ' . $tienda . ' with observation: ' . $observation);

        $proveedor = Proveedor::find($this->proveedorId);
        if (!$proveedor) {
            session()->flash('error', 'Proveedor no encontrado.');
            return;
        }

        // --- INICIO: Validación de tienda antes de marcar como devuelta ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($tienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }

        $articuloCodes = $proveedor->articulos()->pluck('cod_articulo');
        if ($articuloCodes->isEmpty()) {
            session()->flash('info', 'No se encontraron artículos asociados para la actualización.');
            return;
        }

        $updatedCount = Venta::where('id_reporte', $this->reporteId)
            ->whereIn('cod_articulo', $articuloCodes)
            ->where('tienda', $tienda)
            ->whereIn('status', ['pendiente', 'facturado', 'pagado'])
            ->update([
                'status' => 'devuelto',
                'observacion_devolucion' => $observation,
            ]);

        $invoice = ReporteProveedorFactura::where('id_reporte', $this->reporteId)
            ->where('id_proveedor', $this->proveedorId)
            ->where('tienda', $tienda)
            ->first();

        if ($invoice) {
            $invoice->update([
                'status' => 'devuelto',
                'observacion_devolucion' => $observation,
            ]);
            Log::info('markAsDevueltoByTienda: Existing invoice updated. Status: devuelto, Obs: ' . $observation);
        } else {
            ReporteProveedorFactura::create([
                'id_reporte' => $this->reporteId,
                'id_proveedor' => $this->proveedorId,
                'tienda' => $tienda,
                'file_path' => null,
                'file_name' => null,
                'file_type' => null,
                'status' => 'devuelto',
                'observacion_devolucion' => $observation,
            ]);
            Log::info('markAsDevueltoByTienda: New invoice created. Status: devuelto, Obs: ' . $observation);
        }

        $this->invoiceDevolutionObservation = $observation;
        $this->invoiceStatus = 'devuelto';

        session()->flash('message', "¡Ventas de la tienda '{$tienda}' marcadas como devueltas!");
        if ($updatedCount > 0) {
            session()->flash('message', session('message') . " ({$updatedCount} ventas actualizadas).");
        } else {
            session()->flash('info', "No se encontraron ventas para devolver.");
        }

        $this->loadVentas();
        $this->checkInvoiceStatus();
        $this->calculateConsolidatedSalesStatus();
    }

    public function openDevolutionModal()
    {
        if (empty($this->selectedTienda)) {
            session()->flash('error', 'Por favor, selecciona una tienda antes de devolver una factura.');
            return;
        }
        
        // --- INICIO: Validación de tienda antes de abrir el modal ---
        // --- INICIO: Validación de tienda antes de abrir modal ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($this->selectedTienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }

        $this->reset('devolutionObservation');
        $this->resetValidation();
        $this->showDevolutionModal = true;
    }

    public function closeDevolutionModal()
    {
        $this->showDevolutionModal = false;
    }

    public function processDevolution()
    {
        if (empty($this->selectedTienda)) {
            session()->flash('error', 'No se puede procesar la devolución sin una tienda seleccionada.');
            $this->closeDevolutionModal();
            return;
        }

        $this->validate(
            ['devolutionObservation' => 'required|string|min:10|max:500'],
            ['devolutionObservation.required' => 'La observación es obligatoria.']
        );

        $this->markAsDevueltoByTienda($this->selectedTienda, $this->devolutionObservation);
        $this->closeDevolutionModal();
    }

    public function markInvoiceAsFacturado(): void
    {
        if (empty($this->selectedTienda)) {
            session()->flash('error', 'Por favor, selecciona una tienda para marcar la factura como "Facturado".');
            return;
        }

        // --- INICIO: Validación de tienda antes de marcar como facturada ---
        $assignedTiendas = ProveedorTiendaAssignment::where('proveedor_id', $this->proveedorId)->pluck('tienda_nombre');
        if ($assignedTiendas->isNotEmpty() && !$assignedTiendas->contains($this->selectedTienda)) {
            session()->flash('error', 'Operación no permitida. Esta tienda no está asignada a este proveedor.');
            return;
        }
        
        $invoice = ReporteProveedorFactura::where('id_reporte', $this->reporteId)
            ->where('id_proveedor', $this->proveedorId)
            ->where('tienda', $this->selectedTienda)
            ->first();

        if ($invoice) {
            $invoice->update([
                'status' => 'facturado',
                'observacion_devolucion' => null,
            ]);
            Log::info('markInvoiceAsFacturado: Factura marcada como "Facturado". Reporte: ' . $this->reporteId . ', Proveedor: ' . $this->proveedorId . ', Tienda: ' . $this->selectedTienda);

            $articuloCodesDelProveedor = $this->proveedor->articulos->pluck('cod_articulo');

            Venta::where('id_reporte', $this->reporteId)
                ->whereIn('cod_articulo', $articuloCodesDelProveedor)
                ->where('tienda', $this->selectedTienda)
                ->whereNotIn('status', ['pagado'])
                ->update(['status' => 'facturado', 'observacion_devolucion' => null]);

            session()->flash('message', 'La factura y las ventas asociadas para la tienda ' . $this->selectedTienda . ' han sido marcadas como "Facturado".');
        } else {
            session()->flash('info', 'No se encontró una factura para la tienda ' . $this->selectedTienda . ' para marcar como "Facturado". Por favor, adjunta una primero.');
            Log::warning('markInvoiceAsFacturado: No invoice found to mark as "Facturado". Reporte: ' . $this->reporteId . ', Proveedor: ' . $this->proveedorId . ', Tienda: ' . $this->selectedTienda);
        }

        $this->loadVentas();
        $this->checkInvoiceStatus();
        $this->calculateConsolidatedSalesStatus();
    }

    /**
     * Redirige a la página de detalle de facturas (stock).
     */
        public function viewDetails()
    {
        return redirect()->route('detalle.facturas', [
            'reporte' => $this->reporteId,
            'proveedor' => $this->proveedorId,
            'tienda' => $this->selectedTienda
        ]);
    }
    public function render()
    {
        return view('livewire.ver-ventas');
    }
}