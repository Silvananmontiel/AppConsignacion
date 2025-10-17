<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


class Proveedor extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'proveedores';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'rif',
        'proveedor',
        'correo'
    ];

    /**
     * Get the articles for the provider.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function articulos(): HasMany
    {
        return $this->hasMany(Articulo::class, 'id_proveedor');
    }
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * Get the store assignments for the provider.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function tiendaAssignments(): HasMany
    {
        return $this->hasMany(ProveedorTiendaAssignment::class, 'proveedor_id');
    }
}
