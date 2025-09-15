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
        Schema::table('users', function (Blueprint $table) {
            // Añadimos la columna para la llave foránea.
            // Es `nullable` porque no todos los usuarios serán proveedores (ej. administradores).
            // `onDelete('set null')` significa que si un proveedor se elimina, el usuario no se borrará, solo se desvinculará.
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['proveedor_id']);
            $table->dropColumn('proveedor_id');
        });
    }
};