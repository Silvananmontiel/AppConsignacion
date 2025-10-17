<?php

namespace App\Livewire;

use App\Models\Reporte;
use Livewire\Component;

class SugerenciaReporte extends Component
{
    public function render()
    {
        // Obtenemos los reportes ordenados de forma descendente por su ID.
        $reportes = Reporte::orderBy('id', 'desc')->get();

        return view('livewire.sugerencia-reporte', ['reportes' => $reportes]);
    }
}
