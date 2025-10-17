<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;



class Venta extends Model
{
    use HasFactory;

    protected $fillable = [
        'cod_articulo',
        'stock_inicial',
        'compras',
        'entradas',
        'ventas',
        'salidas',
        'stock_final',
        'tienda',
        'id_reporte',
        'status', // <-- Make sure 'status' is here if you mass assign

    ];

    protected $attributes = [
        'status' => 'pendiente', // Set your desired default status here
    ];
    


    // Agrega este Mutador para la columna 'tienda'
    /**
     * Set the 'tienda' attribute, automatically trimming whitespace.
     *
     * @param  string  $value
     * @return void
     */
    // Laravel 10+ usa una sintaxis más moderna, pero setXAttribute sigue funcionando.
    public function setTiendaAttribute($value)
    {
        // Aplica trim() para eliminar espacios antes y después
        $this->attributes['tienda'] = is_string($value) ? trim($value) : $value;
    }

    public function reporte(): BelongsTo
    {
        return $this->belongsTo(Reporte::class, 'id_reporte');
    }
     public function articulo(): BelongsTo
    {
        return $this->belongsTo(Articulo::class, 'cod_articulo', 'cod_articulo');
    }
    public function historial(): HasMany
    {
        return $this->hasMany(Historial::class, 'id_venta');
    }
    public function movimientos()
{
    return $this->hasMany(Movimiento::class, 'cod_articulo', 'cod_articulo');
}

}
