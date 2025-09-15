<?php

// App/Models/ReporteProveedorFactura.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReporteProveedorFactura extends Model
{
    use HasFactory;

    protected $table = 'reporte_proveedor_facturas'; // Ensure correct table name

    protected $fillable = [
        'id_reporte',
        'id_proveedor',
        'tienda',
        'file_path',
        'file_name',
        'file_type',
    ];

    public function reporte()
    {
        return $this->belongsTo(Reporte::class, 'reporte_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}