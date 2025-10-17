<?php

namespace App\Http\Controllers;

use App\Imports\MovimientosImport;
use App\Imports\VentasImport;
use App\Models\Reporte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus; // Importar la fachada Bus para batching
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str; // Para generar UUIDs
use Maatwebsite\Excel\Facades\Excel;

class ReporteController extends Controller
{
    /**
     * Inicia la importación de archivos de ventas y movimientos en un solo lote.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function iniciarImportacion(Request $request)
    {
        // 1. Validación de los archivos
        $request->validate([
            'archivo_ventas'     => 'required|file|mimes:xlsx,xls',
            'archivo_movimientos' => 'required|file|mimes:xlsx,xls',
            'fecha_desde'        => 'required|date',
            'fecha_hasta'        => 'required|date|after_or_equal:fecha_desde',
        ]);

        try {
            // 2. Guardar los archivos temporalmente y obtener sus rutas
            $ventasFilePath = $request->file('archivo_ventas')->store('imports', 'local');
            $movimientosFilePath = $request->file('archivo_movimientos')->store('imports', 'local');

            // 3. Crear un nuevo registro de Reporte en la base de datos
            // Aquí asociamos el batchId con el reporte para rastreo.
            $reporte = Reporte::create([
                'fecha_desde'          => $request->input('fecha_desde'),
                'fecha_hasta'          => $request->input('fecha_hasta'),
                'estado'               => 'procesando', // Estado inicial
                'nombre_archivo_ventas' => $request->file('archivo_ventas')->getClientOriginalName(),
                'nombre_archivo_movimientos' => $request->file('archivo_movimientos')->getClientOriginalName(),
            ]);

            // 4. Crear un ID de lote único para el progreso general
            // Este batchId será el que usemos para consultar el progreso del lote maestro de Laravel
            $masterBatchId = (string) Str::uuid();

            // 5. Despachar los trabajos de importación dentro de un lote de Laravel
            // Cada importador recibirá el ID del reporte y el masterBatchId.
            // El masterBatchId se usará para que los importadores individuales
            // actualicen el progreso en caché bajo una clave consistente.
            
            $batch = Bus::batch([
                // (new VentasImport($reporte->id, $masterBatchId))->onQueue('imports')->onConnection('redis'), // o 'database'
            ])->then(function ($batch) use ($reporte) {
                // Se ejecuta cuando todos los trabajos en el lote han sido completados exitosamente.
                // Cambiamos el estado a 'Carga Completada' como solicitaste.
                $reporte->update(['estado' => 'Carga Completada']);
                Log::info('Lote de importación completado exitosamente para reporte ID: ' . $reporte->id);
            })->catch(function ($batch, $exception) use ($reporte) {
                // Se ejecuta si algún trabajo en el lote falla
                $reporte->update(['estado' => 'fallido']);
                Log::error('Lote de importación fallido para reporte ID: ' . $reporte->id . ' Error: ' . $exception->getMessage());
            })->finally(function ($batch) use ($reporte, $ventasFilePath, $movimientosFilePath) {
                // Se ejecuta siempre al finalizar el lote (éxito o fallo)
                // Aquí podrías limpiar los archivos temporales si no se borraron antes
                // (aunque BaseQueuedImport ya los borra al finalizar su importación individual)
                // Opcional: Asegurarse de que el estado del reporte se actualice si no lo hizo catch/then
                if ($reporte->estado === 'procesando') {
                    $reporte->update(['estado' => 'finalizado_con_advertencias']); // O un estado similar
                }

                
                Log::info('Limpieza de archivos temporales completada para reporte ID: ' . $reporte->id);
            })->dispatch();

            // Guardar el ID del lote maestro en el reporte para futuras consultas de progreso
            $reporte->update(['batch_id' => $batch->id]); // Asumiendo que agregas 'batch_id' a tu tabla 'reportes'

            return response()->json([
                'message' => 'Los archivos se están procesando en segundo plano.',
                'reporteId' => $reporte->id,
                'batchId' => $batch->id, // Este es el ID del lote de Laravel Bus
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Error al iniciar la importación: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'message' => 'Ocurrió un error inesperado al iniciar la importación.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Consulta el progreso de un lote de importación de Laravel Bus.
     *
     * @param  string  $batchId El ID del lote de Laravel Bus.
     * @return \Illuminate\Http\JsonResponse
     */
    public function importProgress(string $batchId)
    {
        try {
            $reporte = Reporte::find($batchId);

            if (!$reporte) {
                return response()->json([
                    'status'    => 'not_found',
                    'message'   => 'Lote de importación no encontrado o ya expirado.',
                    'total'     => 0,
                    'processed' => 0,
                    'error'     => null,
                ], 404);
            }

  
            $overallProgress =  [
                'total'     => 100,
                'processed' => $reporte->progreso_venta,
                'status'    =>  $reporte->progreso_venta < 100 ? 'processing' : 'completed',
            ];

            $status = $overallProgress['status'];
            $errorMessage = $overallProgress['error'];


            return response()->json([
                'total'     => $overallProgress['total'],
                'processed' => $overallProgress['processed'],
                'status'    => $status,
                'error'     => $errorMessage,
            ]);

        } catch (\Throwable $e) {
            Log::error('Error en API de progreso de importación: ' . $e->getMessage(), [
                'batch_id' => $batchId,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'status'    => 'failed',
                'total'     => 0,
                'processed' => 0,
                'error'     => 'Error del servidor al verificar el progreso. Revise los logs.',
            ], 500);
        }
    }
}