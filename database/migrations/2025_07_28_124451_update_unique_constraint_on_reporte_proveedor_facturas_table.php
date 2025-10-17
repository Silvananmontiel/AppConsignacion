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
        Schema::table('reporte_proveedor_facturas', function (Blueprint $table) {
            // 1. Eliminar las restricciones de clave foránea existentes
            // Estos nombres son las convenciones predeterminadas de Laravel.
            // Si usaste nombres personalizados para tus claves foráneas, ajústalos aquí.
            // Se verifica si la columna existe antes de intentar eliminar la FK para evitar errores en instalaciones limpias.
            if (Schema::hasColumn('reporte_proveedor_facturas', 'id_reporte')) {
                $table->dropForeign(['id_reporte']); // Elimina la FK con el nombre por defecto 'reporte_proveedor_facturas_id_reporte_foreign'
            }
            if (Schema::hasColumn('reporte_proveedor_facturas', 'id_proveedor')) {
                $table->dropForeign(['id_proveedor']); // Elimina la FK con el nombre por defecto 'reporte_proveedor_facturas_id_proveedor_foreign'
            }

            // 2. Eliminar el índice único problemático
            // El mensaje de error indica específicamente 'unique_reporte_proveedor_invoice'
            $table->dropUnique('unique_reporte_proveedor_invoice'); 

            // 3. Añadir la nueva restricción de unicidad que incluye 'tienda'
            // Asume que la columna 'tienda' ya fue añadida en una migración anterior.
            $table->unique(['id_reporte', 'id_proveedor', 'tienda'], 'unique_reporte_proveedor_tienda_invoice');

            // 4. Volver a añadir las restricciones de clave foránea
            // Asegúrate de que estas referencias coincidan con tus tablas y columnas reales.
            $table->foreign('id_reporte')->references('id')->on('reportes')->onDelete('cascade');
            $table->foreign('id_proveedor')->references('id')->on('proveedores')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reporte_proveedor_facturas', function (Blueprint $table) {
            // Eliminar las claves foráneas primero en el método down()
            if (Schema::hasColumn('reporte_proveedor_facturas', 'id_reporte')) {
                $table->dropForeign(['id_reporte']);
            }
            if (Schema::hasColumn('reporte_proveedor_facturas', 'id_proveedor')) {
                $table->dropForeign(['id_proveedor']);
            }

            // Eliminar la nueva restricción de unicidad
            $table->dropUnique('unique_reporte_proveedor_tienda_invoice');

            // Volver a añadir la restricción de unicidad antigua (si deseas revertir completamente)
            $table->unique(['id_reporte', 'id_proveedor'], 'unique_reporte_proveedor_invoice');
            
            // Volver a añadir las claves foráneas en el método down()
            $table->foreign('id_reporte')->references('id')->on('reportes')->onDelete('cascade');
            $table->foreign('id_proveedor')->references('id')->on('proveedores')->onDelete('cascade');
        });
    }
};