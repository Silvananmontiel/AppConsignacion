<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reporte extends Model
{
    use HasFactory;

     protected $fillable = [
        'fecha_desde',
        'fecha_hasta',
        'estado',
        'nombre_archivo_ventas',
        'nombre_archivo_movimientos',
        'batch_id',
        'is_public', // <-- AÑADIR ESTA LÍNEA
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
        'is_public' => 'boolean', // <-- AÑADIR ESTA LÍNEA (¡LA MÁS IMPORTANTE!)
    ];

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'id_reporte');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'id_reporte');
    }
}
