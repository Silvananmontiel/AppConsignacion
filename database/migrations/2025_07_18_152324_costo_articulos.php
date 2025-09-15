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
        Schema::create('costo_articulos', function (Blueprint $table) {
            $table->id();
            
            $table->string('cod_articulo'); // mismimo tipo que en articulos
            
            $table->timestamp('desde')->nullable(); // fecha desde cuándo aplica el costo
            $table->decimal('costo', 10, 2)->nullable();
            $table->timestamps();

            // foreign key manual, referenciando 'cod_articulo' en tabla 'articulos'
            $table->foreign('cod_articulo')->references('cod_articulo')->on('articulos')->onDelete('cascade');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('costo_articulos');
    }
};


