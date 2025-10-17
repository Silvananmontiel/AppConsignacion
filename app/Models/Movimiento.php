<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Movimiento extends Model
{
    use HasFactory;

    protected $fillable = [
        'tipo_operacion',
        'usuario_profit',
        'fecha',
        'entradas',
        'salidas',
        'cod_articulo',
        'tienda',
        'id_reporte',
    ];


    // Agrega este Mutador para la columna 'tienda'
    /**
     * Set the tienda attribute.
     *
     * @param  string  $value
     * @return void
     */
    public function setTiendaAttribute(string $value): void
    {
        // Aplica trim() para eliminar espacios antes y después
        $this->attributes['tienda'] = trim($value);
    }

    public function reporte(): BelongsTo
    {
        return $this->belongsTo(Reporte::class, 'id_reporte');
    }
    public function articulos(): BelongsTo
    {
        return $this->belongsTo(Reporte::class, 'cod_articulo');
    }
}