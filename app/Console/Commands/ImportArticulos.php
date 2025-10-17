<?php

namespace App\Console\Commands;

use App\Imports\ArticulosImport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class ImportArticulos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:articulos';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importa los articulos desde el archivo app/Jobs/articulos.csv';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = 'app/Jobs/articulos.csv';
        $fullPath = base_path($filePath);

        if (!file_exists($fullPath)) {
            $this->error("El archivo de articulos no se encuentra en la ruta esperada: {$filePath}");
            $this->line("Por favor, asegúrate de que el archivo 'articulos.csv' exista en esa ubicación.");
            return Command::FAILURE;
        }

        $this->info("Iniciando la importación de articulos desde: {$filePath}");

        Excel::import(new ArticulosImport, $fullPath);

        $this->info('¡Importación de articulos completada exitosamente!');

        return Command::SUCCESS;
    }
}

