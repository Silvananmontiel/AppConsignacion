<?php

namespace App\Console\Commands;

use App\Imports\ProveedoresImport;
use Illuminate\Console\Command;
use App\Models\Proveedor;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Throwable;

class ImportProveedores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:proveedores';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importa los proveedores desde el archivo app/Jobs/proveedores.csv';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = 'app/Jobs/proveedores.csv';
        $fullPath = base_path($filePath);

        if (!file_exists($fullPath)) {
            $this->error("El archivo de proveedores no se encuentra en la ruta esperada: {$filePath}");
            $this->line("Por favor, asegúrate de que el archivo 'proveedores.csv' exista en esa ubicación.");
            return Command::FAILURE;
        }

        $this->info("Iniciando la importación de proveedores desde: {$filePath}");

        try {
            Excel::import(new ProveedoresImport, $fullPath);

            $this->info('¡Importación de proveedores completada exitosamente!');

            return Command::SUCCESS;
        } catch (ValidationException $e) {
            $this->error('La importación falló debido a errores de validación.');
            $failures = $e->failures();

            foreach ($failures as $failure) {
                $this->line("  - Fila: {$failure->row()}. Atributo: {$failure->attribute()}. Error: " . implode(', ', $failure->errors()));
            }

            $this->line('');
            $this->warn('Por favor, corrige los errores en el archivo CSV y vuelve a intentarlo.');
            return Command::FAILURE;
        } catch (Throwable $e) {
            $this->error('Ocurrió un error inesperado durante la importación.');
            $this->error('Mensaje: ' . $e->getMessage());
            $this->line('Revisa el archivo de log de Laravel para más detalles.');
            \Log::error("Error al importar proveedores: " . $e->getMessage(), ['exception' => $e]);

            return Command::FAILURE;
        }
    }
}
