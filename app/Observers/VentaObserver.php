<?php

namespace App\Observers;
use App\Models\Venta;

class VentaObserver
{
    /**
     * Handle the Venta "updated" event.
     *
     * @param  \App\Models\Venta  $venta
     * @return void
     */
    public function updated(Venta $venta): void
    {
        // La lógica de envío de correo se ha movido a FacturaAdmin.php para un control más directo.
    }
}
