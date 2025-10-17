<?php

namespace App\Imports;

use App\Models\Venta;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Events\BeforeSheet;
use Maatwebsite\Excel\Concerns\WithEvents;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\ImportFailed;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Str;
use App\Imports\MovimientosImport;

class VentasImport implements ToCollection, WithEvents, WithHeadingRow, WithChunkReading, ShouldQueue
{

    protected $reporteId;
    protected $batchUuid;
    protected $reporte;
    public $sheetName;
    public $today;
    public $totalRows;
    public $rowsProcessed;
    public $archivo_movimientos;


    public function __construct($reporte, $batchUuid, $archivo_movimientos)
    {
        $this->reporte = $reporte;
        $this->reporteId = $reporte->id;
        $this->batchUuid = $batchUuid;
        $this->sheetName = "";
        $this->today = now();
        $this->totalRows = 0;
        $this->rowsProcessed = 0;
        $this->archivo_movimientos = $archivo_movimientos;
    }
    public function collection(Collection $rows)
    {

        $data = [];
        foreach ($rows as $row) {
            if (!isset($row['articulo'])) {
                Log::warning('Missing required column: articulo', $row->toArray());
                continue;
            };
            $articulo = strval($row['articulo']);
            $articulo = str_replace("-", "", $articulo);
            $articulo = str_replace(".", "", $articulo);
            $articulo = intval($articulo);

            $codArticulo = filter_var($articulo, FILTER_VALIDATE_INT);
            if ($codArticulo === false || $articulo == 0) {
                if ($articulo == null) continue;
                Log::warning('Fila omitida en VentasImport', [
                    'reporte_id' => $this->reporteId,
                    'batch_uuid' => $this->batchUuid,
                    'reason'   => 'Código de artículo inválido o fila de totales/texto.',
                    'row_data' => $row->toArray(),
                ]);
                continue;
            };


            $codArticuloPadded = str_pad($codArticulo, 5, '0', STR_PAD_LEFT);

            $data[] = [
                'id_reporte'    => $this->reporteId,
                'cod_articulo'  => $codArticuloPadded,
                'stock_inicial' => $this->sanitizeNumeric($row['stock_inic'] ?? 0),
                'compras'       => $this->sanitizeNumeric($row['compras'] ?? 0),
                'entradas'      => $this->sanitizeNumeric($row['entradas'] ?? 0),
                'ventas'        => $this->sanitizeNumeric($row['ventas'] ?? 0),
                'salidas'       => $this->sanitizeNumeric($row['salidas'] ?? 0),
                'stock_final'   => $this->sanitizeNumeric($row['stock_f'] ?? 0),
                'tienda'        => $this->sheetName,
                'created_at'   => $this->today,
                'updated_at'   => $this->today,
            ];
        }
        $this->rowsProcessed += count($data);
        $progress = intval($this->rowsProcessed / $this->totalRows * 100);
        $this->reporte->update([
            'progreso_venta' => $progress,
        ]);
        Venta::insert($data);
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
                Log::info("Starting VentasImport for reporte: {$this->reporteId}");
                $this->sheetName = $event->getSheet()->getDelegate()->getTitle();
<<<<<<< HEAD
                $this->sheetName = trim($event->getSheet()->getDelegate()->getTitle());
=======
>>>>>>> 76bd93ba96edfe7c1dbe3f5dd7120b6bb05c63d0
            },
            ImportFailed::class => function (ImportFailed $event) {
                Log::error("VentasImport failed: " . $event->getException()->getMessage());
            },
            BeforeImport::class => function (BeforeImport $event) {
                Log::info("Starting VentasImport for reporte: {$this->reporteId}");
                $totalRowsArray = $event->getReader()->getTotalRows();
                $this->totalRows = array_sum(array_values($totalRowsArray));
                $data = json_encode($this->totalRows);
                Log::info("Total rows: {$data}");
            },
            AfterImport::class => function (AfterImport $event) {
                Excel::import(new MovimientosImport($this->reporte, (string) Str::uuid()), $this->archivo_movimientos);
            }
        ];
    }
}
