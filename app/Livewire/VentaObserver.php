<?php

namespace App\Observers;

use App\Models\Venta;
use App\Mail\FacturaDevueltaMail;
use Illuminate\Support\Facades\Mail;
use App\Models\Reporte;
use App\Models\Tienda;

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
        // 1. Comprobamos si el campo 'status' fue el que cambió y si su nuevo valor es 'devuelto'.
        if ($venta->isDirty('status') && strtolower($venta->status) === 'devuelto') {
            
            // 2. Obtenemos el proveedor a través de la relación: Venta -> Articulo -> Proveedor
            $proveedor = $venta->articulo->proveedor;

            // 3. Verificamos que el proveedor exista y tenga un email configurado.
            if ($proveedor && $proveedor->email) {
                // 4. Obtenemos datos adicionales para el correo.
                $reporte = Reporte::find($venta->id_reporte);
                $tienda = Tienda::find($venta->id_tienda);

                // 5. Preparamos los datos para la plantilla del correo.
                $datosCorreo = [
                    'proveedorNombre' => $proveedor->nombre,
                    'reporteId' => $reporte->id ?? 'N/A',
                    'fechaDesde' => $reporte ? $reporte->fecha_desde->format('d/m/Y') : 'N/A',
                    'fechaHasta' => $reporte ? $reporte->fecha_hasta->format('d/m/Y') : 'N/A',
                    'tiendaNombre' => $tienda->nombre ?? 'Desconocida',
                    'observacion' => $venta->observacion_devolucion ?? 'No se especificó un motivo.',
                ];

                // 6. Encolamos el correo para no retrasar la respuesta al usuario.
                Mail::to($proveedor->email)->queue(new FacturaDevueltaMail(...$datosCorreo));
            }
        }
    }
}