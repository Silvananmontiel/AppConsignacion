<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Costo_articulo extends Model
{

     use HasFactory;

     /**
     * The table associated with the model.
     *
     * @var string
     */
    // protected $table = 'articulos';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'cod_articulo',
        'desde',
        'costo',
        
    ];
       protected $casts = [
        'desde' => 'datetime', // This line ensures 'desde' is cast to a Carbon instance
    ];


    public function costo_articulo(): BelongsTo
    {
        return $this->belongsTo(Costo_articulo::class, 'cod_articulo');
    }
}
