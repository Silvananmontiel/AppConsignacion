<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Articulo extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'articulos';

    protected $primaryKey = 'cod_articulo'; // Assuming this is your primary key
    public $incrementing = false; // Assuming it's not auto-incrementing
    protected $keyType = 'string'; // Assuming it's a string type

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'cod_articulo',
        'descripcion',
        'precio',
        'id_proveedor',

    ];

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'cod_articulo');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class, 'cod_articulo');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor');
    }
    public function costos(): HasMany
    {
        return $this->hasMany(Costo_articulo::class, 'cod_articulo', 'cod_articulo')->orderBy('desde', 'desc');
    }

    public function costoArticulo()
    {
        return $this->hasOne(Costo_articulo::class, 'cod_articulo', 'cod_articulo');
        // Si tu columna en 'costo_articulos' es diferente, por ejemplo 'articulo_codigo',
        // sería: return $this->hasOne(Costo_articulo::class, 'articulo_codigo', 'cod_articulo');
    }

}
