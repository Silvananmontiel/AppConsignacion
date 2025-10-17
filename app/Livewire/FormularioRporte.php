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
     * Valida los encabezados de un archivo Excel contra una lista de columnas requeridas.
     *
     * @param string $filePath La ruta temporal del archivo subido.
     * @param array $columnasRequeridas Las columnas que deben estar presentes en el encabezado.
     * @param array &$missingColumns (Por referencia) Se llena con las columnas faltantes.
     * @return bool Devuelve true si todos los encabezados son válidos, de lo contrario false.
     */
    public function validarEncabezados(string $filePath, array $columnasRequeridas, array &$missingColumns = []): bool
    {
        try {
            // Obtiene los encabezados de la primera hoja del archivo Excel.
            $headers = SimpleExcelReader::create($filePath)->getHeaders();

            if (empty($headers)) {
                $missingColumns = $columnasRequeridas;
                return false;
            }

            // Sanitiza los encabezados leídos (quita espacios, convierte a mayúsculas).
            $sanitizedHeaders = array_map(fn($h) => trim(strtoupper($h)), $headers);

            // Comprueba si todas las columnas requeridas existen en los encabezados del archivo.
            $missingColumns = array_diff(array_map('strtoupper', $columnasRequeridas), $sanitizedHeaders);

            return empty($missingColumns);
        } catch (\Exception $e) {
            Log::error('Error validando encabezados de Excel: ' . $e->getMessage(), ['path' => $filePath]);
            $missingColumns = $columnasRequeridas; // Asumimos que todas faltan si hay un error de lectura.
            return false;
        }
    }

    /**
     * Inicia el proceso de creación del reporte y despacho de trabajos.
     */
    public function crearReporte()
    {
        $this->validate();

        // --- INICIO: Validación de encabezados de los archivos Excel ---
        $columnasVentas = ['ARTICULO', 'DESCRIPCION', 'STOCK INIC', 'COMPRAS', 'ENTRADAS', 'VENTAS', 'SALIDAS', 'STOCK F'];
        $faltantesVentas = [];
        if (!$this->validarEncabezados($this->archivo_ventas->getRealPath(), $columnasVentas, $faltantesVentas)) {
            session()->flash('error', 'El archivo de ventas no cumple con el formato correcto. Valide las siguientes columnas: ' . implode(', ', $faltantesVentas));
            $this->resetFileInputs();
            return;
        }

        $columnasMovimientos = ['TIPO OP', 'ID USUARIO', 'FECHA', 'ENTRADAS', 'SALIDAS', 'CODIGO ARTICULO'];
        $faltantesMovimientos = [];
        if (!$this->validarEncabezados($this->archivo_movimientos->getRealPath(), $columnasMovimientos, $faltantesMovimientos)) {
            session()->flash('error', 'El archivo de movimientos no cumple con el formato correcto. Valide las siguientes columnas: :  ' . implode(', ', $faltantesMovimientos));
            $this->resetFileInputs();
            return;
        }
        // --- FIN: Validación de encabezados ---

        $this->isImporting = true;
        $this->progress = 0;
        $this->statusMessage = 'Iniciando importación en segundo plano...';
        $this->importStatus = 'processing';
        $this->batchId = null;

        try {
            Log::info('Iniciando crearReporte. Reporte para fechas: ' . $this->fecha_desde . ' a ' . $this->fecha_hasta);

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

            Log::info("Reporte ID {$reporte->id} creado en la base de datos.");

            // 2. Guardar los archivos temporalmente y obtener sus rutas relativas
            $ventasPath = $this->archivo_ventas->store('temp_imports');
            $movimientosPath = $this->archivo_movimientos->store('temp_imports');

            Log::info("Archivos guardados temporalmente. Ventas: {$ventasPath}, Movimientos: {$movimientosPath}");

            // 3. Despachar los trabajos de importación dentro de un lote de Laravel
            // Cada importador recibirá el ID del reporte y la ruta del archivo.
            $batch = Bus::batch([
                new ProcessVentasImport($reporte->id, (string) Str::uuid(), $ventasPath),
                new ProcessMovimientosImport($reporte->id, (string) Str::uuid(), $movimientosPath)
            ])->then(function ($batch) use ($reporte) {
                // Se ejecuta cuando todos los trabajos en el lote han sido completados exitosamente.
                $reporte->update(['estado' => 'Carga Completada']);
                Log::info('Importación completada para reporte ID: ' . $reporte->id);
            })->catch(function ($batch, $exception) use ($reporte) {
                // Se ejecuta si algún trabajo en el lote falla.
                $reporte->update(['estado' => 'fallido']);
                Log::error('Importación fallida para reporte ID: ' . $reporte->id, [
                    'error' => $exception->getMessage()
                ]);
            })->finally(function ($batch) use ($reporte, $ventasPath, $movimientosPath) {
                // Se ejecuta siempre, al final del lote (éxito o fallo).
                // Limpiamos los archivos temporales.
                Storage::delete([$ventasPath, $movimientosPath]);
                Log::info("Bloque finally del lote ejecutado. Limpieza de archivos para reporte ID: {$reporte->id}");
            })->dispatch();

            // Actualizar el reporte con el ID del lote para poder consultar su progreso
            Log::info("Lote despachado con ID: {$batch->id} para el reporte ID: {$reporte->id}");

            $reporte->update(['batch_id' => $batch->id]);
            $this->batchId = $batch->id;

            session()->flash('message', 'Archivos subidos. La importación ha comenzado en segundo plano.');
            $this->dispatch('import-started', batchId: $reporte->id);
            $this->resetFileInputs();
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Error de validación en crearReporte: ' . $e->getMessage(), ['errors' => $e->errors()]);
            session()->flash('error', 'Error de validación: ' . $e->getMessage());
            $this->isImporting = false;
        } catch (\Throwable $e) {
            // Este es el log más importante si algo falla de forma inesperada.
            Log::critical("Error catastrófico en crearReporte: " . $e->getMessage(), [
                'exception' => $e, 'trace' => $e->getTraceAsString()]);
            session()->flash('error', 'Error: ' . $e->getMessage());
            $this->isImporting = false;
        }
    }

    public function render()
    {
        return view('livewire.formulario-rporte');
    }
}
