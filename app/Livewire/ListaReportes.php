<?php

namespace App\Livewire;


use App\Models\Reporte;
use Livewire\Component;
use Livewire\WithPagination;

class ListaReportes extends Component
{
    use WithPagination;

    // Ya no necesitamos $refreshComponent aquí. Livewire re-ejecutará render()
    // automáticamente si el método es llamado por un evento y luego se renderiza la vista.

    /**
     * Elimina un reporte de la base de datos.
     * @param Reporte $reporte
     * @return void
     */
    public function delete(Reporte $reporte)
    {
        $reporte->delete();

        session()->flash('message', 'Reporte eliminado exitosamente.');

        // Forzamos la actualización de la página actual para refrescar la lista
        $this->resetPage();
    }

    /**
     * Alterna el estado de publicación (is_public) de un reporte.
     *
     * @param Reporte $reporte
     * @return void
     */
   public function togglePublicStatus(int $reporteId)
{
    $reporte = Reporte::find($reporteId);
    if (!$reporte) {
        session()->flash('message', 'Error: No se pudo encontrar el reporte.');
        return;
    }

    $reporte->is_public = !$reporte->is_public;
    $reporte->save();

    session()->flash('message', 'Estado de publicación actualizado.');

    // Resetear la página para que Livewire actualice el listado y que la tabla refleje el cambio
    $this->resetPage();
}


    /**
     * Renderiza el componente.
     *
     * @return \Illuminate\View\View
     */
    public function render()
    {
        // Obtenemos los reportes paginados y ordenados por el más reciente
        // Esta línea siempre traerá el estado más reciente de la DB.
        $reportes = Reporte::latest()->paginate(10);

        return view('livewire.lista-reportes', [
            'reportes' => $reportes,
        ]);
    }
}
