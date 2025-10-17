<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ArticulosSinProveedorImport; // Asegúrate de que este 'use' sea correcto
use Throwable;

class ImportadorArticulos extends Component
{
    use WithFileUploads;

    public $file;

    protected $rules = [
        'file' => 'required|mimes:xlsx,xls|max:10240', // Archivo Excel de hasta 10MB
    ];

    protected $messages = [
        'file.required' => 'Debes seleccionar un archivo para importar.',
        'file.mimes' => 'El archivo debe ser de tipo Excel (xlsx o xls).',
        'file.max' => 'El tamaño del archivo no debe exceder los 10MB.',
    ];

    public function import()
    {
        $this->validate();

        try {
            Excel::import(new ArticulosSinProveedorImport, $this->file);
            session()->flash('message', '¡Artículos importados exitosamente! Se han asociado al proveedor 43.');
            $this->file = null; // Limpia el input del archivo después de la importación exitosa
        } catch (Throwable $e) {
            session()->flash('error', 'Ocurrió un error: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.importador-articulos');
    }
}