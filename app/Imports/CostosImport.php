<?php

namespace App\Imports;

use App\Models\Articulo;
use App\Models\Costo_articulo;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithUpserts;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class CostosImport implements ToModel, WithHeadingRow, WithBatchInserts, WithChunkReading, WithUpserts, ShouldQueue
{
    private $existingArticleCodes;

    public function __construct()
    {
        // Se cachean los códigos de artículo existentes para evitar consultar la BD en cada fila.
        $this->existingArticleCodes = Articulo::pluck('cod_articulo')->flip();
    }

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // 1. Validar que las columnas requeridas no estén vacías
        if (empty($row['cod_articulo']) || !isset($row['costo']) || empty($row['desde'])) {
            Log::warning('Importación de costos: Fila omitida por datos faltantes.', ['row' => $row]);
            return null; // Omitir esta fila
        }

        // 2. Limpiar y validar el código del artículo
        $cleanedArticulo = preg_replace('/[^0-9]/', '', strval($row['cod_articulo']));
        if (empty($cleanedArticulo)) {
            Log::warning('Importación de costos: Código de artículo inválido.', ['row' => $row]);
            return null;
        }
        $codArticuloPadded = str_pad($cleanedArticulo, 5, '0', STR_PAD_LEFT);

        // 3. Verificar si el artículo existe en la base de datos
        if (!$this->existingArticleCodes->has($codArticuloPadded)) {
            Log::warning('Importación de costos: Artículo no existe.', ['cod_articulo' => $codArticuloPadded, 'row' => $row]);
            return null;
        }

                // 4. Validar y normalizar el costo para aceptar formatos como 5, 5.00, 5,00 y 1.234,56
        $costoRaw = (string) ($row['costo'] ?? 0);

        // Lógica para manejar diferentes formatos numéricos (ej. con comas o puntos).
        // Si contiene coma, asumimos que es el separador decimal (formato español/europeo).
        if (strpos($costoRaw, ',') !== false) {
            // Quitamos los puntos (separadores de miles) y reemplazamos la coma por punto decimal.
            $costoNormalizado = str_replace('.', '', $costoRaw);
            $costoNormalizado = str_replace(',', '.', $costoNormalizado);
        } else {
            // Si no hay coma, el formato ya debería ser válido para filter_var (ej. 5 o 5.00).
            $costoNormalizado = $costoRaw;
        }

        $costo = filter_var($costoNormalizado, FILTER_VALIDATE_FLOAT);
        if ($costo === false) {
            Log::warning('Importación de costos: Valor de costo inválido.', ['row' => $row]);
            return null;
        }

        // 5. Parsear la fecha
        try {
            $fechaDesde = is_numeric($row['desde']) ? Carbon::instance(ExcelDate::excelToDateTimeObject($row['desde'])) : Carbon::parse($row['desde']);
            $fechaDesdeFormatted = $fechaDesde->format('Y-m-d');
        } catch (\Exception $e) {
            Log::warning('Importación de costos: Formato de fecha inválido.', ['row' => $row, 'error' => $e->getMessage()]);
            return null;
        }

        // Si todas las validaciones pasan, se retorna una nueva instancia del modelo para ser insertada/actualizada.
        // El trait WithUpserts se encargará de la lógica de updateOrCreate de forma masiva.
        return new Costo_articulo([
            'cod_articulo' => $codArticuloPadded,
            'desde'        => $fechaDesdeFormatted,
            'costo'        => $costo,
        ]);
    }

    /**
     * Define las columnas únicas para la operación de "upsert" (actualizar o crear).
     */
    public function uniqueBy()
    {
        return ['cod_articulo', 'desde'];
    }

    public function batchSize(): int
    {
        return 1000;
    }

    public function chunkSize(): int
    {
        return 1000;
    }
}

