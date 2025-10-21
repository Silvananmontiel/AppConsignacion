<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo Reporte de Ventas Publicado</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { width: 90%; max-width: 600px; margin: 20px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; }
        h1 { color: #2c3e50; }
        ul { list-style-type: none; padding: 0; }
        li { margin-bottom: 10px; }
        strong { color: #34495e; }
        .footer { margin-top: 20px; font-size: 0.9em; color: #7f8c8d; }
    </style>
</head>
<body>
    <div class="container">
        <h3>Un Gusto Saludarle!</h3>
        <p>Se ha publicado un nuevo reporte de ventas con el que podrá elaborar sus notas de cobro.</p>
        
        <h4>Detalles del Reporte</h4>
        <ul>
            <li><strong>Número de Reporte:</strong> {{ $reporte->id }}</li>
            <li><strong>Periodo:</strong> Desde el {{ $reporte->fecha_desde->format('d/m/Y') }} hasta el {{ $reporte->fecha_hasta->format('d/m/Y') }}</li>
        </ul>
        <p>Puede acceder al sistema para ver los detalles completos y gestionar sus notas de cobro, haciendo clic <a href="https://consignacion.vidapetsoficial.com/login">Aquí</a></p>
        <div class="footer">
            <p>Gracias,</p>
            <img src="{{ $message->embed(public_path('images/FirmaCompras.png')) }}" alt="Firma del Departamento de Compras" style="width: 200px; height: auto;">
        </div>
    </div>
</body>
</html>
