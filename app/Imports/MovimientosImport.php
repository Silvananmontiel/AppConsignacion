<?php

namespace App\Imports;

use App\Models\Movimiento;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use App\Models\Venta;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Events\BeforeSheet;
use Maatwebsite\Excel\Events\ImportFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use App\Models\Reporte;

class MovimientosImport implements ToCollection, WithEvents, WithHeadingRow, WithChunkReading, ShouldQueue
{
    protected $reporteId;
    protected $reporte;
    protected $batchUuid;
    public $sheetName;
    public $today;
    public $totalRows;
    public $rowsProcessed;

    public function __construct(Reporte $reporte, string $batchUuid)
    {
        $this->reporte = $reporte;
        $this->reporteId = $reporte->id;
        $this->batchUuid = $batchUuid;
        $this->sheetName = "";
        $this->today = now();
        $this->totalRows = 0;
        $this->rowsProcessed = 0;
    }

    public function collection(Collection $rows)
    {
        $data = [];
        foreach ($rows as $row) {
            if (!isset($row['codigo_articulo'])) {
                Log::warning('Missing required column: codigo_articulo', $row->toArray());
                continue;
            }
            $articulo = strval($row['codigo_articulo']);
            $articulo = str_replace("-", "", $articulo);
            $articulo = str_replace(".", "", $articulo);
            $articulo = intval($articulo);

            $codArticulo = filter_var($articulo, FILTER_VALIDATE_INT);
            if ($codArticulo === false || $articulo == 0) {
                if ($articulo == null) continue;
                Log::warning('Fila omitida en MovimientosImport', [
                    'reporte_id' => $this->reporteId,
                    'reason'     => 'Código de artículo inválido o fila de totales/texto.',
                    'row_data'   => $row->toArray(),
                ]);
                continue;
            }

            $codArticuloPadded = str_pad($codArticulo, 5, '0', STR_PAD_LEFT);
             $fecha = null;
            if (!empty($row['fecha'])) {
                try {
                    // Maatwebsite/Excel puede convertir fechas de Excel en instancias de Carbon o cadenas de fecha.
                    // También puede ser una fecha en formato serial de Excel (un número).
                    // Carbon::parse es bastante flexible, pero para los seriales de Excel, necesitamos una función específica.
                    if (is_numeric($row['fecha'])) {
                        $fecha = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['fecha']);
                    } else {
                        $fecha = \Carbon\Carbon::parse($row['fecha']);
                    }
                } catch (\Exception $e) {
                    Log::warning('No se pudo analizar la fecha en MovimientosImport', [
                        'reporte_id' => $this->reporteId,
                        'row_data'   => $row->toArray(),
                        'error'      => $e->getMessage(),
                    ]);
                    $fecha = null; // Establecer en nulo si falla el análisis
                }
            }
            $tipo_op = $row['tipo_op'] ?? null;

            $tienda = $this->sheetName;
            $entradas = $this->sanitizeNumeric($row['entradas'] ?? 0);
            $salidas = $this->sanitizeNumeric($row['salidas'] ?? 0);
           if ($tipo_op == 'DCLI') {
            $venta = Venta::where('cod_articulo', $codArticuloPadded)->where('tienda', $tienda)->first();
            if ($venta) {
                // Aseguramos que los valores sean tratados como enteros antes de la resta
                $venta->entradas = (int) $venta->entradas - (int) $entradas;
                $venta->ventas = (int) $venta->ventas - (int) $entradas; // También aplica para 'ventas' por consistencia
                $venta->save();
            }
        }

            $data[] = [
                'id_reporte'      => $this->reporteId,
                'tipo_operacion'  => $tipo_op,
                'usuario_profit'  => $row['id_usuario'] ?? null,
                'fecha'           => $fecha,
                'entradas'        => $entradas,
                'salidas'         => $salidas,
                'cod_articulo'    => $codArticuloPadded,
                'tienda'          => $tienda,
                'created_at'      => $this->today,
                'updated_at'      => $this->today,
            ];
        }
        if ($this->totalRows > 0) {
            $this->rowsProcessed += count($rows);
            $progress = intval(($this->rowsProcessed / $this->totalRows) * 100);
            $this->reporte->update(['progreso_movimiento' => $progress]);
        }

        Movimiento::insert($data);
    }

    public function chunkSize(): int
    {
        return 5000;
    }

    private function sanitizeNumeric($value, float $default = 0.0): float
    {
        return is_numeric($value) ? (float) $value : $default;
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event) {
                Log::info("Starting MovimientosImport for reporte: {$this->reporteId}");
<<<<<<< HEAD
                $this->sheetName = trim($event->getSheet()->getTitle());
=======
                $this->sheetName = $event->getSheet()->getTitle();
>>>>>>> 76bd93ba96edfe7c1dbe3f5dd7120b6bb05c63d0
                $this->totalRows = $event->getSheet()->getDelegate()->getHighestRow() - 1; // Restar la fila de encabezado
                Log::info("Total rows in sheet '{$this->sheetName}': {$this->totalRows}");
            },
            ImportFailed::class => function (ImportFailed $event) {
                Log::error("MovimientosImport failed: " . $event->getException()->getMessage());
            },
        ];
    }
}
