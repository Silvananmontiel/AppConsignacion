<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Venta;
use App\Models\Reporte;
use App\Models\Articulo;
use Illuminate\Support\LazyCollection;
use Spatie\SimpleExcel\SimpleExcelReader;
use ZipArchive;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessVentasImport implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $reporteId,
        public string $jobId,
        public string $filePath
    ) {}

<<<<<<< HEAD
    /**1
=======
    /**
>>>>>>> 76bd93ba96edfe7c1dbe3f5dd7120b6bb05c63d0
     * Gets the names of worksheets from an Excel (XLSX) file.
     *
     * @param string $pFilename The path to the XLSX file.
     * @return array An array of worksheet names, or an empty array if an error occurs.
     */
    public function getWorksheetNames(): array
    {
        $pFilename = Storage::path($this->filePath);
        $worksheetNames = [];

        if (!file_exists($pFilename)) {
            Log::warning("File not found for import: {$pFilename}");
            return $worksheetNames;
        }

        $zip = new ZipArchive();
        if ($zip->open($pFilename) === TRUE) {
            $workbookXmlContent = $zip->getFromName('xl/workbook.xml');

            if ($workbookXmlContent !== false) {
                $workbook = simplexml_load_string($workbookXmlContent);

                if ($workbook) {
                    foreach ($workbook->sheets->sheet as $sheet) {
                        $attributes = $sheet->attributes();
                        if (isset($attributes['name'])) {
<<<<<<< HEAD
                            $worksheetNames[] = (string) $attributes['name'];
=======
                            $worksheetNames[] = trim((string) $attributes['name']);
>>>>>>> 76bd93ba96edfe7c1dbe3f5dd7120b6bb05c63d0
                        }
                    }
                }
            }
            $zip->close();
        } else {
            Log::error("Failed to open Excel file as ZIP: {$pFilename}");
        }

        return $worksheetNames;
    }


    public function handle()
    {
        $reporte = Reporte::find($this->reporteId);
        if (!$reporte) {
            Log::error("No se encontró el reporte con ID {$this->reporteId} en ProcessVentasImport.");
            $this->fail("No se encontró el reporte con ID {$this->reporteId}.");
            return;
        }

        $start = microtime(true);
        logger('Start Job took: ' . (microtime(true) - $start) . ' seconds');
        $sheetNames = $this->getWorksheetNames();
        logger('get sheet names: ' . (microtime(true) - $start) . ' seconds');

        $today = now();
        $file = SimpleExcelReader::create(Storage::path($this->filePath));

        $existingArticleCodes = Articulo::pluck('cod_articulo')->all();
        $existingArticleCodes = array_flip($existingArticleCodes);

        foreach ($sheetNames as $sheetName) {
            $file->fromSheetName($sheetName)
                ->getRows()
                ->chunk(5000)
                ->each(function (LazyCollection $rows) use ($sheetName, $today, $start, &$existingArticleCodes) {

                    $bulkData = $rows
                        ->map(function (array $row, $index) use ($sheetName, $today, &$existingArticleCodes) {
                            if (!isset($row['ARTICULO'])) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) due to missing 'ARTICULO' column. Row data: " . json_encode($row));
                                return null;
                            }

                            $articuloRaw = strval($row['ARTICULO']);
                            $cleanedArticulo = preg_replace('/[^0-9]/', '', $articuloRaw);

                            if (empty($cleanedArticulo) || !ctype_digit($cleanedArticulo)) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) due to invalid 'ARTICULO' value after cleaning (not purely digits or empty). Original: '{$articuloRaw}'. Cleaned: '{$cleanedArticulo}'. Row data: " . json_encode($row));
                                return null;
                            }

                            if (intval($cleanedArticulo) === 0 && $cleanedArticulo !== '0') {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) because 'ARTICULO' value became zero after cleaning and was not originally '0'. Original: '{$articuloRaw}'. Cleaned: '{$cleanedArticulo}'. Row data: " . json_encode($row));
                                return null;
                            }

                            $codArticuloPadded = str_pad($cleanedArticulo, 5, '0', STR_PAD_LEFT);

                            if (!isset($existingArticleCodes[$codArticuloPadded])) {
                                // Obtener la descripción del archivo
                                $descripcion = $row['DESCRIPCION'] ?? 'ARTICULO CREADO AUTOMATICAMENTE';
                                
                                try {
                                    Articulo::create([
                                        'cod_articulo' => $codArticuloPadded,
                                        'id_proveedor' => 43,
                                        'descripcion' => $descripcion, // Usamos la descripción del archivo
                                    ]);

                                    $existingArticleCodes[$codArticuloPadded] = true;
                                    Log::info("Nuevo artículo '{$codArticuloPadded}' creado automáticamente durante la importación de ventas con descripción: '{$descripcion}'");
                                } catch (\Exception $e) {
                                    Log::error("Falló la creación automática del artículo '{$codArticuloPadded}' durante la importación de ventas.", [
                                        'error' => $e->getMessage(),
                                        'row' => $row
                                    ]);
                                    return null;
                                }
                            }

                            return [
                                'id_reporte'    => $this->reporteId,
                                'cod_articulo'  => $codArticuloPadded,
                                'stock_inicial' => $this->sanitizeNumeric($row['STOCK INIC'] ?? 0),
                                'compras'       => $this->sanitizeNumeric($row['COMPRAS'] ?? 0),
                                'entradas'      => $this->sanitizeNumeric($row['ENTRADAS'] ?? 0),
                                'ventas'        => $this->sanitizeNumeric($row['VENTAS'] ?? 0),
                                'salidas'       => $this->sanitizeNumeric($row['SALIDAS'] ?? 0),
                                'stock_final'   => $this->sanitizeNumeric($row['STOCK F'] ?? 0),
                                'tienda'        => $sheetName,
                                'created_at'    => $today,
                                'updated_at'    => $today,
                            ];
                        })
                        ->filter()
                        ->values()
                        ->toArray();


                    logger('proccess sheet tooks: ' . (microtime(true) - $start) . ' seconds');

                    if (!empty($bulkData)) {
                        Venta::insert($bulkData);
                        logger('saving data tooks: ' . (microtime(true) - $start) . ' seconds');
                    } else {
                        logger('No valid data to insert for sheet: ' . $sheetName . ' after filtering.');
                    }
                });
        }
    }

    private function sanitizeNumeric($value, float $default = 0.0): float
    {
        return is_numeric($value) ? (float) $value : $default;
    }
}