<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   // ...
public function up()
{
    Schema::table('reporte_proveedor_facturas', function (Blueprint $table) {
        $table->string('tienda')->after('id_proveedor')->nullable(); // O no nullable si siempre debe tener una tienda
        // Considera añadir una restricción única si la combinación (reporte, proveedor, tienda) debe ser única
        // $table->unique(['id_reporte', 'id_proveedor', 'tienda'], 'reporte_prov_tienda_unique');
    });
}

public function down()
{
    Schema::table('reporte_proveedor_facturas', function (Blueprint $table) {
        $table->dropColumn('tienda');
        // Si añadiste la restricción única, también debes eliminarla en down
        // $table->dropUnique('reporte_prov_tienda_unique');
    });
}
// ...
};
