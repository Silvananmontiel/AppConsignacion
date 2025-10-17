<?php


namespace App\Livewire;

use App\Imports\CostosImport;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ImportadorCostos extends Component
{

    use WithFileUploads;

    public $file;

    public function import()
    {
        $this->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        try {
            // Al implementar ShouldQueue en la clase CostosImport, Maatwebsite/Excel
            // se encargará de poner la importación en la cola de trabajos automáticamente.
            Excel::import(new CostosImport, $this->file);

            session()->flash('message', 'El archivo de costos se está procesando en segundo plano. Los nuevos costos se reflejarán en breve.');

            $this->reset('file');
        } catch (Throwable $e) {
            Log::error('Error al iniciar la importación de costos: ' . $e->getMessage());
            session()->flash('error', 'Ocurrió un error al iniciar la importación de costos. Por favor, revise el archivo e intente de nuevo.');
        }


    }

    public function render()
    {
        return view('livewire.importador-costos');
    }
}

