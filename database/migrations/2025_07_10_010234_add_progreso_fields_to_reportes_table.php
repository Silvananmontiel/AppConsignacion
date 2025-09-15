<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reportes', function (Blueprint $table) {
           $table->integer('progreso_venta')->nullable()->after('batch_id'); 
            $table->integer('progreso_movimiento')->nullable()->after('progreso_venta');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reportes', function (Blueprint $table) {
            $table->dropColumn('progreso_venta');
            $table->dropColumn('progreso_movimiento');
        });
    }
};
