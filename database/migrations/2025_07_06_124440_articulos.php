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
        Schema::create('articulos', function (Blueprint $table) {
            $table->id();
            $table->string('cod_articulo')->unique();
            $table->string('descripcion');
            $table->decimal('precio', 10, 2)->nullable();
            $table->foreignId('id_proveedor')->constrained('proveedores');
            $table->timestamps();
        });
    }



    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articulos');
    }
};
