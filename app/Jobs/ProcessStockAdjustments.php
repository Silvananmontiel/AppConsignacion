<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessStockAdjustments implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The ID of the report to process.
     *
     * @var int
     */
    public $reporteId;

    /**
     * Create a new job instance.
     *
     * @param int $reporteId
     */
    public function __construct(int $reporteId)
    {
        $this->reporteId = $reporteId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        // Si el lote ha sido cancelado, no hacemos nada.
        if ($this->batch() && $this->batch()->cancelled()) {
            return;
        }

        Log::info("Iniciando ajuste de stock para el reporte ID: {$this->reporteId}");

        try {
            // Agrupamos los movimientos 'dcli' para obtener los totales a restar
            $adjustments = DB::table('movimientos')
                ->select(
                    'cod_articulo',
                    'tienda',
                    DB::raw('SUM(entradas) as total_entradas_dcli'),
                    DB::raw('SUM(salidas) as total_salidas_dcli')
                )
                ->where('id_reporte', $this->reporteId)
                ->where('tipo_operacion', 'dcli')
                ->groupBy('cod_articulo', 'tienda');

            // Actualizamos la tabla 'ventas' uniendo los resultados del agrupamiento anterior
            $updatedRows = DB::table('ventas as v')
                ->joinSub($adjustments, 'm', function ($join) {
                    $join->on('v.cod_articulo', '=', 'm.cod_articulo')
                         ->on('v.tienda', '=', 'm.tienda');
                })
                ->where('v.id_reporte', $this->reporteId)
                ->update([
                    'entradas' => DB::raw('v.entradas - m.total_entradas_dcli'),
                    'ventas' => DB::raw('v.ventas - m.total_salidas_dcli')
                ]);

            Log::info("Ajuste de stock completado para el reporte ID: {$this->reporteId}. Filas actualizadas: {$updatedRows}");

        } catch (\Throwable $e) {
            Log::error("Error durante el ajuste de stock para el reporte ID: {$this->reporteId}", [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Si estamos en un lote, podemos marcarlo como fallido para detener el proceso.
            if ($this->batch()) {
                $this->batch()->cancel();
            }

            // Relanzamos la excepción para que el job se marque como fallido en la cola.
            throw $e;
        }
    }
}

