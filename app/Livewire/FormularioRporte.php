<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Reporte;
use App\Imports\VentasImport;
use App\Imports\MovimientosImport;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Bus;
use App\Jobs\ProcessVentasImport;
use App\Jobs\ProcessMovimientosImport;
use App\Models\Movimiento;
use App\Models\Venta;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\SimpleExcel\SimpleExcelReader;
use PhpOffice\PhpSpreadsheet\IOFactory;

class FormularioRporte extends Component
{

    use WithFileUploads;

    public $archivo_ventas;
    public $archivo_movimientos;
    public $fecha_desde;
    public $fecha_hasta;

    // Propiedades para el progreso (manejadas por Alpine.js, pero Livewire puede inicializarlas)
    public $isImporting = false;
    public $progress = 0;
    public $statusMessage = '';
    public $importStatus = '';
    public $batchId = null; // Este será el ID del lote de Laravel Bus

    protected $rules = [
        'fecha_desde'       => 'required|date',
        'fecha_hasta'       => 'required|date|after_or_equal:fecha_desde',
        'archivo_ventas'    => 'required|file|mimes:xlsx,xls|max:10240', // 10MB
        'archivo_movimientos' => 'required|file|mimes:xlsx,xls|max:10240', // 10MB
    ];

    /**
     * Resetea las propiedades de los archivos después de la subida.
     */
    public function resetFileInputs()
    {
        $this->archivo_ventas = null;
        $this->archivo_movimientos = null;
    }

    /**
     * Inicia el proceso de creación del reporte y despacho de trabajos.
     */
    public function crearReporte()
    {
        $this->validate();

        $this->isImporting = true;
        $this->progress = 0;
        $this->statusMessage = 'Iniciando importación en segundo plano...';
        $this->importStatus = 'processing';
        $this->batchId = null;

        try {
            // 1. Create report record
            $reporte = Reporte::create([
                'fecha_desde' => $this->fecha_desde,
                'fecha_hasta' => $this->fecha_hasta,
                'estado' => 'procesando',
                'nombre_archivo_ventas' => $this->archivo_ventas->getClientOriginalName(),
                'nombre_archivo_movimientos' => $this->archivo_movimientos->getClientOriginalName(),
                'progreso_venta' => 0,
                'progreso_movimiento' => 0
            ]);

            $ventasPath = $this->archivo_ventas->store('temp_imports');
            $absolutePath = storage_path('app/private/' . $ventasPath);
            $movimientosPath = $this->archivo_movimientos->store('temp_imports');
            $movimientosAbsolutePath = storage_path('app/private/' . $movimientosPath);
            ProcessVentasImport::dispatch($reporte, $absolutePath, $movimientosAbsolutePath);

            // Excel::import(new VentasImport($reporte, (string) Str::uuid(), $movimientosPath), $this->archivo_ventas);




            // 2. Store files in temporary disk first
            // $ventasPath = $this->archivo_ventas->store('temp_imports');
            // $movimientosPath = $this->archivo_movimientos->store('temp_imports');
            // 3. Dispatch import jobs with file paths instead of file objects
            // $batch = Bus::batch([
            //     new ProcessVentasImport($reporte->id, (string) Str::uuid(), $ventasPath),
            //     new ProcessMovimientosImport($reporte->id, (string) Str::uuid(), $movimientosPath)
            // ])->then(function ($batch) use ($reporte) {
            //     $reporte->update(['estado' => 'completado']);
            //     Log::info('Importación completada para reporte ID: ' . $reporte->id);
            // })->catch(function ($batch, $exception) use ($reporte) {
            //     $reporte->update(['estado' => 'fallido']);
            //     Log::error('Importación fallida para reporte ID: ' . $reporte->id, [
            //         'error' => $exception->getMessage()
            //     ]);
            // })->finally(function ($batch) use ($reporte, $ventasPath, $movimientosPath) {
            //     if ($reporte->estado === 'procesando') {
            //         $reporte->update(['estado' => 'finalizado_con_advertencias']);
            //     }

            //     // Cleanup temporary files
            //     Storage::delete([$ventasPath, $movimientosPath]);
            //     Log::info('Proceso finalizado para reporte ID: ' . $reporte->id);
            // })->dispatch();

            // Update report with batch ID
            // $reporte->update(['batch_id' => $batch->id]);
            // $this->batchId = $batch->id;

            session()->flash('message', 'Archivos subidos. La importación ha comenzado en segundo plano.');
            $this->dispatch('import-started', batchId: $reporte->id);
            $this->resetFileInputs();
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Validation error in crearReporte: ' . $e->getMessage());
            session()->flash('error', 'Error de validación: ' . $e->getMessage());
            $this->isImporting = false;
        } catch (\Throwable $e) {
            Log::error("Error in crearReporte: " . $e->getMessage(), ['exception' => $e]);
            session()->flash('error', 'Error: ' . $e->getMessage());
            $this->isImporting = false;
        }
    }

    public function render()
    {
        return view('livewire.formulario-rporte');
    }
}
