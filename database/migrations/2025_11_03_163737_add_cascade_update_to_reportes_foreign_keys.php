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
        // Tabla 'ventas'
        Schema::table('ventas', function (Blueprint $table) {
            // 1. Eliminar la restricción de clave foránea existente
            $table->dropForeign(['id_reporte']);

            // 2. Volver a añadir la restricción con onUpdate('cascade')
            $table->foreign('id_reporte')
                  ->references('id')->on('reportes')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });

        // Tabla 'movimientos'
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropForeign(['id_reporte']);

            $table->foreign('id_reporte')
                  ->references('id')->on('reportes')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });

        // Tabla 'reporte_proveedor_facturas'
        Schema::table('reporte_proveedor_facturas', function (Blueprint $table) {
            $table->dropForeign(['id_reporte']);

            $table->foreign('id_reporte')
                  ->references('id')->on('reportes')
                  ->onDelete('cascade')
                  ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir cambios en 'ventas'
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['id_reporte']);

            $table->foreign('id_reporte')
                  ->references('id')->on('reportes')
                  ->onDelete('cascade'); // Sin onUpdate
        });

        // Revertir cambios en 'movimientos'
        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropForeign(['id_reporte']);

            $table->foreign('id_reporte')
                  ->references('id')->on('reportes')
                  ->onDelete('cascade'); // Sin onUpdate
        });

        // Revertir cambios en 'reporte_proveedor_facturas'
        Schema::table('reporte_proveedor_facturas', function (Blueprint $table) {
            $table->dropForeign(['id_reporte']);

            $table->foreign('id_reporte')
                  ->references('id')->on('reportes')
                  ->onDelete('cascade'); // Sin onUpdate
        });
    }
};
