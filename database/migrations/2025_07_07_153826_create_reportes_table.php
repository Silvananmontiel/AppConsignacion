<?php

// database/migrations/xxxx_xx_xx_xxxxxx_create_reportes_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reportes', function (Blueprint $table) {
            $table->id();
            $table->date('fecha_desde');
            $table->date('fecha_hasta');
            $table->string('estado')->default('pendiente'); // <--- ¡Asegúrate de que esta línea exista!
            $table->string('nombre_archivo_ventas')->nullable(); // <--- Y estas también
            $table->string('nombre_archivo_movimientos')->nullable(); // <--- Y estas también
            $table->string('batch_id')->nullable(); // <--- Y esta para el job batching
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reportes');
    }
};