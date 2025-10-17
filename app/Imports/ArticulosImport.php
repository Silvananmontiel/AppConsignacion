<?php

namespace App\Imports;

use App\Models\Articulo;
use App\Models\Proveedor;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class ArticulosImport implements ToModel, WithHeadingRow, WithCustomCsvSettings, WithChunkReading
{
    /**
     * Procesa cada fila del archivo CSV.
     *
     * @param array $row
     * @return \Illuminate\Database\Eloquent\Model|null
     */
   public function model(array $row)
{
    $cod_articulo = isset($row['codigo']) ? trim($row['codigo']) : null;
    $descripcion = isset($row['descripcion']) ? trim($row['descripcion']) : null;
    $precioRaw = isset($row['precio']) ? trim($row['precio']) : null;
    $id_proveedor = isset($row['id_proveedor']) ? trim($row['id_proveedor']) : null;

    $precio = null;
    if ($precioRaw !== null) {
        $precio = str_replace(',', '.', $precioRaw);
        $precio = is_numeric($precio) ? (float) $precio : null;
    }

    if (empty($cod_articulo) || !isset($id_proveedor)) {
        Log::warning('Fila de artículo omitida por datos faltantes (código o proveedor).', ['row' => $row]);
        return null;
    }

    // Check if the supplier exists before trying to create the article
    $proveedorExists = Proveedor::where('id', $id_proveedor)->exists();

    if (!$proveedorExists) {
        // Log a warning and skip this row if the supplier does not exist
        Log::warning('Fila de artículo omitida: El proveedor con ID ' . $id_proveedor . ' no existe.', ['row' => $row]);
        return null;
    }

    return Articulo::updateOrCreate( // Use updateOrCreate to avoid duplicates and update existing ones
        ['cod_articulo' => $cod_articulo],
        [
            'descripcion'  => $descripcion,
            'precio'       => $precio,
            'id_proveedor' => $id_proveedor,
        ]
    );
}

    /**
     * Configuración del CSV (delimitador y codificación).
     *
     * @return array
     */
    public function getCsvSettings(): array
    {
        return [
            'delimiter' => ';',
            'input_encoding' => 'UTF-8',
        ];
    }

    /**
     * Define el tamaño del chunk para procesar el archivo por partes.
     *
     * @return int
     */
    public function chunkSize(): int
    {
        return 1000;
    }
}
