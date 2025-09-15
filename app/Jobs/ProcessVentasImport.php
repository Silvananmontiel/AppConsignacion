<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Venta;
use App\Models\Articulo; // Importante: Necesitamos el modelo Articulo
use Illuminate\Support\LazyCollection;
use Spatie\SimpleExcel\SimpleExcelReader;
use ZipArchive;
use Illuminate\Support\Facades\Log; // Importante: Para registrar los errores

class ProcessVentasImport implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public $reporte,
        public $absolutePath,
        public $movimientosPath
    ) {}

    /**
     * Gets the names of worksheets from an Excel (XLSX) file.
     *
     * @param string $pFilename The path to the XLSX file.
     * @return array An array of worksheet names, or an empty array if an error occurs.
     */
    public function getWorksheetNames(): array
    {
        $pFilename = $this->absolutePath;
        $worksheetNames = [];

        // Verifica si el archivo existe
        if (!file_exists($pFilename)) {
            // Registra una advertencia si el archivo no se encuentra
            Log::warning("File not found for import: {$pFilename}");
            return $worksheetNames;
        }

        $zip = new ZipArchive();
        if ($zip->open($pFilename) === TRUE) {
            // Busca el archivo 'xl/workbook.xml' dentro del archivo ZIP (Excel es un ZIP)
            $workbookXmlContent = $zip->getFromName('xl/workbook.xml');

            if ($workbookXmlContent !== false) {
                // Carga el contenido XML
                $workbook = simplexml_load_string($workbookXmlContent);

                if ($workbook) {
                    // Itera sobre las hojas y extrae sus nombres
                    foreach ($workbook->sheets->sheet as $sheet) {
                        $attributes = $sheet->attributes();
                        if (isset($attributes['name'])) {
                            $worksheetNames[] = (string) $attributes['name'];
                        }
                    }
                }
            }
            $zip->close();
        } else {
            // Maneja el error al abrir el archivo ZIP (ej. archivo corrupto, no es un zip)
            Log::error("Failed to open Excel file as ZIP: {$pFilename}");
        }

        return $worksheetNames;
    }


    public function handle()
    {
        $start = microtime(true);
        logger('Start Job took: ' . (microtime(true) - $start) . ' seconds');
        $sheetNames = $this->getWorksheetNames();
        logger('get sheet names: ' . (microtime(true) - $start) . ' seconds');

        $today = now();
        $file = SimpleExcelReader::create($this->absolutePath);

        // --- Cargar todos los códigos de artículo existentes una sola vez ---
        // Esto es mucho más eficiente que consultar la base de datos para cada fila del Excel.
        // Usamos array_flip para una búsqueda O(1) (constante) en el array.
        $existingArticleCodes = Articulo::pluck('cod_articulo')->all();
        $existingArticleCodes = array_flip($existingArticleCodes); // Convierte valores a claves para búsqueda rápida

        foreach ($sheetNames as $sheetName) {
            $file->fromSheetName($sheetName)
                ->getRows()
                ->chunk(5000)
                ->each(function (LazyCollection $rows) use ($sheetName, $today, $start, $existingArticleCodes) {

                    $bulkData = $rows
                        ->map(function (array $row, $index) use ($sheetName, $today, $existingArticleCodes) {
                            // Si la columna 'ARTICULO' no existe, omite la fila y registra
                            if (!isset($row['ARTICULO'])) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) due to missing 'ARTICULO' column. Row data: " . json_encode($row));
                                return null;
                            }

                            $articuloRaw = strval($row['ARTICULO']);

                            // --- CAMBIO CLAVE: Limpiar el string de ARTICULO de todos los caracteres no numéricos ---
                            // Esto eliminará guiones, puntos, espacios, letras, etc., dejando solo los dígitos.
                            $cleanedArticulo = preg_replace('/[^0-9]/', '', $articuloRaw);

                            // --- CAMBIO CLAVE: Validación más robusta para códigos de artículo ---
                            // Validar si la cadena limpia contiene solo dígitos y no está vacía.
                            // `ctype_digit()` es más adecuado aquí ya que `preg_replace` ya eliminó no-dígitos.
                            if (empty($cleanedArticulo) || !ctype_digit($cleanedArticulo)) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) due to invalid 'ARTICULO' value after cleaning (not purely digits or empty). Original: '{$articuloRaw}'. Cleaned: '{$cleanedArticulo}'. Row data: " . json_encode($row));
                                return null;
                            }

                            // Convertir a entero solo para la lógica de '0' si es necesaria, pero el padding se aplicará a la cadena.
                            // Si el valor original era solo caracteres no numéricos (ej. "---"), $cleanedArticulo sería vacío,
                            // y la validación anterior ya lo habría capturado. Si es "0", intval("0") es 0.
                            if (intval($cleanedArticulo) === 0 && $cleanedArticulo !== '0') { // Asegura que "0" real no se omita si es un código válido
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) because 'ARTICULO' value became zero after cleaning and was not originally '0'. Original: '{$articuloRaw}'. Cleaned: '{$cleanedArticulo}'. Row data: " . json_encode($row));
                                return null;
                            }

                            // Rellena el código del artículo con ceros a la izquierda para que coincida con el formato de la base de datos
                            // Se usa $cleanedArticulo directamente para str_pad, ya que es una cadena de dígitos.
                            $codArticuloPadded = str_pad($cleanedArticulo, 5, '0', STR_PAD_LEFT);

                            // --- Verificar si el código de artículo existe ---
                            // Si el código de artículo no se encuentra en nuestra lista de artículos existentes,
                            // omite la fila y registra el problema.
                            if (!isset($existingArticleCodes[$codArticuloPadded])) {
                                Log::warning("Skipping row in sheet '{$sheetName}' (row index: {$index}) because 'cod_articulo' '{$codArticuloPadded}' does not exist in 'articulos' table. Row data: " . json_encode($row));
                                return null;
                            }

                            // Si todo es válido, retorna los datos para la inserción
                            return [
                                'id_reporte'    => $this->reporte->id,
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
                        ->filter() // Elimina todas las entradas que son `null` (las filas omitidas)
                        ->values() // Reindexa el array después de filtrar
                        ->toArray(); // Convierte la colección a un array para la inserción masiva


                    logger('proccess sheet tooks: ' . (microtime(true) - $start) . ' seconds');

                    // Solo inserta si hay datos válidos
                    if (!empty($bulkData)) {
                        Venta::insert($bulkData);
                        logger('saving data tooks: ' . (microtime(true) - $start) . ' seconds');
                    } else {
                        logger('No valid data to insert for sheet: ' . $sheetName . ' after filtering.');
                    }
                });
        }
        ProcessMovimientosImport::dispatch($this->reporte, $this->movimientosPath);
    }

    private function sanitizeNumeric($value, float $default = 0.0): float
    {
        return is_numeric($value) ? (float) $value : $default;
    }
}

