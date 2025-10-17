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
        Schema::create('reporte_proveedor_facturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_reporte')->constrained('reportes'); // Foreign key to reports table
            $table->foreignId('id_proveedor')->constrained('proveedores'); // Foreign key to proveedores table
            $table->string('file_path'); // Path to the stored file
            $table->string('file_name'); // Original file name
            $table->string('file_type', 10); // e.g., 'pdf', 'jpg', 'png'
            $table->timestamps();

            // Ensure uniqueness for a given report and provider
            $table->unique(['id_reporte', 'id_proveedor'], 'unique_reporte_proveedor_invoice');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reporte_proveedor_facturas');
    }
};