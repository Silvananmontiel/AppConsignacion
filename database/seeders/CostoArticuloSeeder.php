<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Articulo;
use App\Models\costo_articulo;
use Illuminate\Support\Carbon;

class CostoArticuloSeeder extends Seeder
{
    public function run()
    {
        $articulos = Articulo::all();

        foreach ($articulos as $articulo) {
            Costo_articulo::create([
                'cod_articulo' => $articulo->cod_articulo,
                'desde' => Carbon::now(),   // o cualquier fecha que prefieras
                'costo' => $articulo->precio,
            ]);
        }
    }
}
