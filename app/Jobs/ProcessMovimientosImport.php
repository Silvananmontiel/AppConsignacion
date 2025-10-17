<?php

namespace App\Jobs;

use App\Models\Reporte;
use App\Models\Movimiento;
use App\Models\Venta;
use App\Models\Articulo;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use ZipArchive;
use Illuminate\Support\LazyCollection;
use Spatie\SimpleExcel\SimpleExcelReader;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessMovimientosImport implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $reporteId,
        public string $jobId,
        public string $filePath
    ) {}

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
            Log::error("No se encontró el reporte con ID {$this->reporteId} en ProcessMovimientosImport.");
            $this->fail("No se encontró el reporte con ID {$this->reporteId}.");
            return;
        }


        $start = microtime(true);
        logger('Start Job took: ' . (microtime(true) - $start) . ' seconds');
        $sheetNames = $this->getWorksheetNames();
        logger('get sheet names: ' . (microtime(true) - $start) . ' seconds');

        $today = now();

        // Carga todos los códigos de artículo existentes una sola vez para búsqueda rápida
        $existingArticleCodes = Articulo::pluck('cod_articulo')->all();
        $existingArticleCodes = array_flip($existingArticleCodes);

        foreach ($sheetNames as $sheetName) {
            // Usamos noHeaderRow() para obtener datos crudos y evitar errores con encabezados de fecha.
            $rawRows = SimpleExcelReader::create(Storage::path($this->filePath))
                ->fromSheetName($sheetName)
                ->noHeaderRow()
                ->getRows();

            // Si la hoja está vacía, la saltamos.
            if ($rawRows->isEmpty()) {
                logger("Sheet '{$sheetName}' is empty. Skipping.");
                continue;
            }

            // Manualmente extraemos y sanitizamos los encabezados de la primera fila.
            $headerRow = $rawRows->first();
            $headers = array_map(function ($header) {
                if ($header instanceof \DateTimeInterface) {
                    return $header->format('Y-m-d H:i:s'); // Convertir objeto de fecha a texto
                }
                return trim(strval($header));
            }, $headerRow);

            // Verificamos que la columna crítica exista en nuestros encabezados sanitizados.
            if (!in_array('CODIGO ARTICULO', $headers)) {
                Log::warning("Skipping sheet '{$sheetName}' because it's missing the required column 'CODIGO ARTICULO'.");
                continue; // Saltar a la siguiente hoja
            }

            // Procesamos las filas de datos (todas excepto la primera que era el encabezado).
            $dataRows = $rawRows->skip(1);

            $dataRows->chunk(5000)
                ->each(function (LazyCollection $rows) use ($sheetName, $today, $start, $existingArticleCodes, $headers) {

                    $bulkData = $rows
                        ->map(function (array $rowData, $index) use ($sheetName, $today, $existingArticleCodes, $headers) {

                            // Manualmente creamos el array asociativo para asegurar que las claves son strings.
                            $row = [];
                            foreach ($headers as $i => $headerName) {
                                if ($headerName !== '') { // Ignorar columnas con encabezado vacío
                                    $row[$headerName] = $rowData[$i] ?? null;
                                }
                            }

                            $articuloRaw = strval($row['CODIGO ARTICULO']);

                            // FILTRO PREVIO: omitir filas con textos comunes de subtotales o encabezados
                            $skipTexts = ['SUBTOTALES:', 'SUBTOTAL:', 'SALDO INICIAL', 'TOTAL', 'TOTALES', 'SUMATORIA'];
                            if (in_array(strtoupper(trim($articuloRaw)), $skipTexts)) {
                                return null;
                            }

                            // Limpiar la cadena dejando solo dígitos
                            $cleanedArticulo = preg_replace('/[^0-9]/', '', $articuloRaw);

                            // Validar que el valor limpio contenga solo dígitos y no esté vacío
                            if (empty($cleanedArticulo) || !ctype_digit($cleanedArticulo)) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) due to invalid 'CODIGO ARTICULO' after cleaning (not purely digits or empty). Original: '{$articuloRaw}'. Cleaned: '{$cleanedArticulo}'. Row data: " . json_encode($row));
                                return null;
                            }

                            // Validar que el código no sea cero a menos que sea originalmente "0"
                            if (intval($cleanedArticulo) === 0 && $cleanedArticulo !== '0') {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) because 'CODIGO ARTICULO' value became zero after cleaning and was not originally '0'. Original: '{$articuloRaw}'. Cleaned: '{$cleanedArticulo}'. Row data: " . json_encode($row));
                                return null;
                            }

                            $codArticuloPadded = str_pad($cleanedArticulo, 5, '0', STR_PAD_LEFT);

                            if (!isset($existingArticleCodes[$codArticuloPadded])) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) because 'cod_articulo' '{$codArticuloPadded}' does not exist in 'articulos' table for movimientos. Row data: " . json_encode($row));
                                return null;
                            }

                            $fecha = null;
                            if (!empty($row['FECHA'])) {
                                try {
                                    $dateValue = $row['FECHA'];
                                    if ($dateValue instanceof \DateTimeInterface) {
                                        // El lector ya lo convirtió a un objeto de fecha.
                                        $fecha = Carbon::instance($dateValue);
                                    } elseif (is_numeric($dateValue)) {
                                        // Es un número serial de fecha de Excel.
                                        $fecha = Date::excelToDateTimeObject($dateValue);
                                    } elseif (is_string($dateValue) && $dateValue !== '') {
                                        // Es un string que necesita ser parseado.
                                        $fecha = Carbon::parse($dateValue);
                                    }
                                } catch (\Exception $e) {
                                    Log::warning('No se pudo analizar la fecha en ProcessMovimientosImport', [
                                        'reporte_id' => $this->reporte->id,
                                        'row_data'   => $row,
                                        'error'      => $e->getMessage(),
                                    ]);
                                    $fecha = null; // Asegurarse de que sea nulo si falla
                                }
                            }

                            // **AQUÍ ESTÁ LA MEJORA**
                            // Obtenemos el valor y lo forzamos a ser una cadena para evitar valores nulos.
                            // Si el valor de la columna no existe o es nulo, se convierte en una cadena vacía.
                            $tipo_op_raw = $row['TIPO OP'] ?? '';
                            $tipo_operacion = strtoupper(trim($tipo_op_raw));

                            // Usamos el valor sanitizado para la validación de vacíos.
                            if (empty($tipo_operacion)) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) due to empty 'TIPO OP'. Row data: " . json_encode($row));
                                return null;
                            }

                            $tienda = $sheetName;
                            $entradas = $this->sanitizeNumeric($row['ENTRADAS'] ?? 0);
                            $salidas = $this->sanitizeNumeric($row['SALIDAS'] ?? 0);

                            return [
                                'id_reporte'     => $this->reporteId,
                                'tipo_operacion' => $tipo_operacion, // Usamos la variable ya sanitizada.
                                'usuario_profit' => $row['ID USUARIO'] ?? null,
                                'fecha'          => $fecha,
                                'entradas'       => $entradas,
                                'salidas'        => $salidas,
                                'cod_articulo'   => $codArticuloPadded,
                                'tienda'         => $tienda,
                                'created_at'     => $today,
                                'updated_at'     => $today,
                            ];
                        })->filter()->values()->toArray();

                    logger('proccess sheet tooks: ' . (microtime(true) - $start) . ' seconds');

                    if (!empty($bulkData)) {
                        Movimiento::insert($bulkData);
                        logger('saving data tooks: ' . (microtime(true) - $start) . ' seconds');
                    } else {
                        logger('No valid data to insert for sheet: ' . $sheetName . ' after filtering.');
                    }
                });
        }

        // --- OPTIMIZACIÓN: Realizar todos los ajustes de 'DCLI' al final en una sola operación ---
        // Esto es mucho más eficiente que hacer una consulta a la BD por cada fila de DCLI.
        try {
            Log::info("Starting DCLI stock adjustment for report ID: {$this->reporteId}");

            // 1. Agrupar los movimientos 'DCLI' para obtener los totales a restar por artículo y tienda.
            $adjustments = DB::table('movimientos')
                ->select(
                    'cod_articulo',
                    'tienda',
                    DB::raw('SUM(entradas) as total_entradas_dcli')
                )
                ->where('id_reporte', $this->reporteId)
                ->where('tipo_operacion', 'DCLI')
                ->groupBy('cod_articulo', 'tienda');

            // 2. Obtener las ventas que serán modificadas para registrar su estado anterior en el historial.
            $ventasToLog = DB::table('ventas as v')
                ->joinSub($adjustments, 'm', function ($join) {
                    $join->on('v.tienda', '=', 'm.tienda')
                         ->whereRaw('CAST(v.cod_articulo AS UNSIGNED) = CAST(m.cod_articulo AS UNSIGNED)');
                })
                ->where('v.id_reporte', $this->reporteId)
                ->select('v.*') // Seleccionar todos los campos de la venta original
                ->get();

            // 3. Preparar los datos para la inserción masiva en 'historial'.
            if ($ventasToLog->isNotEmpty()) {
                $historialData = $ventasToLog->map(function ($venta) {
                    return [
                        'id_venta'               => $venta->id,
                        'reporte_id'             => $venta->id_reporte,
                        'tienda'                 => $venta->tienda,
                        'cod_articulo'           => $venta->cod_articulo,
                        'stock_inicial_anterior' => $venta->stock_inicial,
                        'compras_anterior'       => $venta->compras,
                        'entradas_anterior'      => $venta->entradas,
                        'ventas_anterior'        => $venta->ventas,
                        'salidas_anterior'       => $venta->salidas,
                        'stock_final_anterior'   => $venta->stock_final,
                        'observacion'            => 'Devolución a Cliente',
                        'fecha_ajuste'           => now(),
                        'created_at'             => now(),
                        'updated_at'             => now(),
                    ];
                })->toArray();

                DB::table('historial')->insert($historialData);
                Log::info(count($historialData) . " DCLI history records created for report ID: {$this->reporteId}");
            }

            // 4. Actualizar la tabla 'ventas' uniendo los resultados del agrupamiento anterior.
            // Se restan las 'entradas' de DCLI tanto de 'entradas' como de 'ventas' en la tabla de ventas.
            $updatedRows = DB::table('ventas as v')
                ->joinSub($adjustments, 'm', function ($join) {
                    // Unimos por tienda y comparamos los códigos de artículo como números
                    // para que '9' coincida con '00009', ignorando los ceros a la izquierda.
<<<<<<< HEAD
                    $join->on('v.tienda', '=', 'm.tienda')                   
=======
                    $join->on('v.tienda', '=', 'm.tienda')
>>>>>>> 76bd93ba96edfe7c1dbe3f5dd7120b6bb05c63d0
                         ->whereRaw('CAST(v.cod_articulo AS UNSIGNED) = CAST(m.cod_articulo AS UNSIGNED)');
                })
                ->where('v.id_reporte', $this->reporteId)
                ->update([
                    'entradas' => DB::raw('v.entradas - m.total_entradas_dcli'),
                    'ventas' => DB::raw('v.ventas - m.total_entradas_dcli') // Asumiendo que esta es la lógica correcta
                ]);

            Log::info("DCLI stock adjustment completed for report ID: {$this->reporteId}. Rows updated: {$updatedRows}");

        } catch (\Throwable $e) {
            Log::error("Error during DCLI stock adjustment for report ID: {$this->reporteId}", [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            // Si estamos en un lote, podríamos querer cancelarlo o manejar el error.
            if ($this->batch()) {
                $this->batch()->cancel();
            }
        }
    }

    private function sanitizeNumeric($value, float $default = 0.0): float
    {
        return is_numeric($value) ? (float) $value : $default;
    }
}
