<?php

namespace App\Livewire;

use App\Mail\ReportePublicado;
use App\Models\Reporte;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithPagination;

class ListaReportes extends Component
{
    use WithPagination;

    /**
     * Cambia el estado de visibilidad de un reporte (público/oculto).
     * Si se hace público, envía una notificación por correo a todos los proveedores.
     *
     * @param int $reporteId
     * @return void
     */
    public function togglePublicStatus(int $reporteId): void
    {
        $reporte = Reporte::find($reporteId);
        if ($reporte) {
            $reporte->is_public = !$reporte->is_public;
            $reporte->save();

            if ($reporte->is_public) {
                // Si el reporte se acaba de publicar, enviamos la notificación.
                // $proveedores = User::role('proveedor')->whereNotNull('email')->get();
                $proveedores = User::role('sistemas')->whereNotNull('email')->get();

                foreach ($proveedores as $proveedorUser) {
                    // Usamos `queue` para no ralentizar la interfaz del usuario.
                    // Asegúrate de tener configurado tu sistema de colas (queue).
                    Mail::to($proveedorUser->email)->queue(new ReportePublicado($reporte));
                }

                session()->flash('message', 'Reporte publicado y notificaciones enviadas a los proveedores.');
            } else {
                // Si se oculta, solo mostramos un mensaje.
                session()->flash('message', 'El reporte ha sido ocultado.');
            }
        }
    }

    public function delete(int $reporteId): void
    {
        $reporte = Reporte::find($reporteId);
        if ($reporte) {
            $reporte->delete();
            session()->flash('message', 'Reporte eliminado exitosamente.');
        }
    }

    public function render()
    {
        return view('livewire.lista-reportes', [
            'reportes' => Reporte::orderBy('id', 'desc')->paginate(10),
        ]);
    }
}
