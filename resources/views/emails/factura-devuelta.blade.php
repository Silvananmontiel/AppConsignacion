@component('mail::message')
# Notificación de Devolución - Reporte N° {{ $reporteId }}

Un Gusto Saludarle **{{ $proveedorNombre }}**,

Te informamos que se ha registrado una devolución de su nota de cobro de la tienda **{{ $tiendaNombre }}** asociada al Reporte N° {{ $reporteId }} del período comprendido del **{{ $fechaDesde }}** al **{{ $fechaHasta }}**.

### A continuacion detalles de la Devolución:
- **Tienda:** {{ $tiendaNombre }}
- **Motivo de la Devolución:** {{ $observacion }}

Puedes revisar los detalles completos accediendo al portal de consignación.

@component('mail::button', ['url' => 'https://consignacion.vidapetsoficial.com/login'])
Acceder al Portal
@endcomponent

Gracias,<br/>
**Departamento de Compras**<br/>
Caracas.<br/>
**Whatsapp:** 04123911543
@endcomponent
