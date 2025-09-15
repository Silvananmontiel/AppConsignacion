<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProveedorTiendaAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'proveedor_id',
        'tienda_nombre',
    ];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }
}
