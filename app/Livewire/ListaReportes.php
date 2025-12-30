<?php

namespace App\Livewire;
 
 
use App\Mail\ReportePublicado;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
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
    public function togglePublicStatus(Reporte $reporte)
    {
        $reporte->is_public = !$reporte->is_public;
        $reporte->save();
 
        if ($reporte->is_public) {
            // Si el reporte se acaba de publicar, enviamos la notificación.
            // $usersToNotify = User::role(['sistemas', 'proveedor', 'compras'])->whereNotNull('email')->get();
             $usersToNotify = User::role(['sistemas'])->whereNotNull('email')->get();
 
            // Nos aseguramos de que haya usuarios a quienes notificar
            if ($usersToNotify->isNotEmpty()) {
                foreach ($usersToNotify as $user) {
                // Usamos `queue` para no ralentizar la interfaz del usuario.
                // Asegúrate de tener configurado tu sistema de colas (queue).
                Mail::to($user->email)->queue(new ReportePublicado($reporte));
                }
            }
 
            session()->flash('message', 'Reporte publicado y notificaciones enviadas a los usuarios correspondientes.');
        } else {
            // Si se oculta, solo mostramos un mensaje.
            session()->flash('message', 'El reporte ha sido ocultado.');
        }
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
