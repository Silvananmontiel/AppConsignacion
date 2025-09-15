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
        Schema::create('historial', function (Blueprint $table) {
            $table->id();
            $table->string('observacion')->nullable();
            $table->foreignId('id_venta')->constrained('ventas')->onDelete('cascade');
            // If you need the other columns mentioned in your SQL query,
            // you must add them here. For example:
            $table->unsignedBigInteger('reporte_id')->nullable(); // Assuming it's a foreign key or just an ID
            $table->string('tienda')->nullable();
            $table->string('cod_articulo')->nullable();
            $table->integer('stock_inicial_anterior')->default(0);
            $table->integer('compras_anterior')->default(0);
            $table->integer('entradas_anterior')->default(0);
            $table->integer('ventas_anterior')->default(0);
            $table->integer('salidas_anterior')->default(0);
            $table->integer('stock_final_anterior')->default(0);
            $table->timestamp('fecha_ajuste')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Correctly drop the 'historial' table
        Schema::dropIfExists('historial');
    }
};

