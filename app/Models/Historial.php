<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Historial extends Model
{
    use HasFactory;

    protected $table = 'historial';

    protected $fillable = [
        'observacion',
        
        'id_venta', // This is correct
        // Add other columns here if you add them to the migration
         'reporte_id',
         'tienda',
         'cod_articulo',
         'stock_inicial_anterior',
         'compras_anterior',
         'entradas_anterior',
         'ventas_anterior',
         'salidas_anterior',
         'stock_final_anterior',
         'fecha_ajuste',
    ];

    /**
     * Get the venta that owns the Historial.
     */
    public function venta()
{
    return $this->belongsTo(\App\Models\Venta::class, 'id_venta');
}

 // Define la relación con el modelo Articulo
    public function articulo()
    {
        return $this->belongsTo(Articulo::class, 'cod_articulo', 'cod_articulo');
    }

    // Si también necesitas la relación con Reporte (aunque el error no la menciona, la usas en el código)
    public function reporte()
    {
        return $this->belongsTo(Reporte::class, 'reporte_id', 'id');
    }


}

