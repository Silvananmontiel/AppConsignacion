<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Orden extends Model
{
    use HasFactory;
    protected $fillable = [
        'reporte_id',
        'proveedor_id',
        'tienda',
        'cod_articulo',
        'ventas',
        'stock_final',
        'reposicion',
        'correlativo_tienda',
    ];

    /**
     * Obtiene el artículo asociado a la orden.
     */
    public function articulo()
    {
        // La clave local es 'cod_articulo' en la tabla 'ordenes'
        // La clave foránea es 'cod_articulo' en la tabla 'articulos'
        return $this->belongsTo(Articulo::class, 'cod_articulo', 'cod_articulo');
    }
}
