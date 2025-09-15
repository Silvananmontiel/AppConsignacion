<?php

namespace App\Imports;

use App\Models\Articulo;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
// Elimina WithBatchInserts si lo tenías
// Elimina WithChunkReading si lo tenías

class ArticulosSinProveedorImport implements ToModel, WithHeadingRow
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        // ... tu código de depuración debe ir aquí
        // Asegúrate de usar la clave correcta: 'cod_articulo'
        if (empty($row['cod_articulo']) || empty($row['descripcion'])) {
            return null;
        }

        $cleanedArticulo = preg_replace('/[^0-9]/', '', strval($row['cod_articulo']));
        $codArticuloPadded = str_pad($cleanedArticulo, 5, '0', STR_PAD_LEFT);

        return Articulo::updateOrCreate(
            [
                'cod_articulo' => $codArticuloPadded,
            ],
            [
                'descripcion' => $row['descripcion'],
                'id_proveedor' => 43,
                'precio' => is_numeric($row['precio'] ?? null) ? (float) $row['precio'] : 0.00,
            ]
        );
    }
    
    // Y elimina también los métodos batchSize() y chunkSize() si están presentes
    // public function batchSize(): int { ... }
    // public function chunkSize(): int { ... }
}