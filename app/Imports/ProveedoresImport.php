<?php

namespace App\Imports;

use App\Models\Proveedor;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class ProveedoresImport implements ToModel, WithHeadingRow, WithValidation
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // Se utiliza updateOrCreate para evitar duplicados basados en el RIF.
        // Si el RIF ya existe, actualiza el nombre. Si no, crea un nuevo proveedor.
        return Proveedor::updateOrCreate(
           ['rif' => trim($row['rif'])],
            [
                'proveedor' => trim($row['proveedor']),
                'correo' => !empty($row['correo']) ? trim($row['correo']) : null,
            ]
        );
    }

    /**
     * Define las reglas de validación para cada fila.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            // Valida que el 'rif' exista en el CSV. La unicidad la maneja updateOrCreate.
            'rif' => 'required|string',
            // Valida que el 'proveedor' (nombre) exista y sea una cadena.
            'proveedor' => 'required|string|max:255',
            // Valida que el 'correo' tenga formato de email si está presente.
            'correo' => 'nullable|string|email|max:255',
        ];
    }

    /**
     * Define mensajes de validación personalizados.
     *
     * @return array
     */
    public function customValidationMessages()
    {
        return [
            'rif.required' => 'El RIF es obligatorio en la fila :row.',
            'proveedor.required' => 'El nombre del proveedor es obligatorio en la fila :row.',
            'correo.email' => 'El formato del correo en la fila :row no es válido.',
        ];
    }
}
