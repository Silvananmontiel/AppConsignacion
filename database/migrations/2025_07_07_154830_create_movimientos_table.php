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
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_operacion');
            $table->string('usuario_profit');
            $table->datetime('fecha')->nullable();
            $table->integer('entradas')->default(0);
            $table->integer('salidas')->default(0);
            $table->string('tienda');
            $table->string('cod_articulo')->index()->constrained('articulos')->onDelete('cascade');
            $table->foreignId('id_reporte')->constrained('reportes')->onDelete('cascade');
            $table->timestamps();
            $table->foreign('cod_articulo')->references('cod_articulo')->on('articulos')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
