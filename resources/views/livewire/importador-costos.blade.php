<main>
    {{-- Mensajes de sesión --}}
    @if (session()->has('message'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('message')" positive class="w-full max-w-md"/>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('error')" negative class="w-full max-w-md"/>
        </div>
    @endif
    @error('file')
        <div class="flex justify-center mb-4">
            <x-alert :title="$message" negative class="w-full max-w-md"/>
        </div>
    @enderror

    <div>
        <flux:heading size="lg">Importar Costos de Artículos</flux:heading>
        <flux:text class="mt-2">
            Sube un archivo Excel para actualizar los costos de los artículos.
        </flux:text>
    </div>

    <x-card rounded="3xl" class="mb-6 mt-4">
        <form wire:submit.prevent="import">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start justify-items-center">
                <div class="w-full flex flex-col items-center border-r-2 border-gray-200 dark:border-gray-700 pr-4">
                    <flux:text class="text-left w-full mt-4 mb-9"><b>Subir Archivo de Costos:</b></flux:text>
                    <div class="mt-6 flex items-center justify-center bg-gray-100 shadow-md dark:bg-secondary-700 rounded-xl h-48 w-full max-w-xs">
                        <label for="file-upload" class="flex flex-col items-center justify-center w-full h-full cursor-pointer">
                            <x-icon name="cloud-arrow-up" class="w-16 h-16 text-blue-600 dark:text-gray-100"/>
                            <p class="text-blue-600 dark:text-gray-100">Haz clic aquí para subir un archivo</p>
                            <input type="file" id="file-upload" wire:model="file" class="hidden" accept=".xlsx,.xls">
                        </label>
                    </div>
                    @if ($file)
                        <p class="mt-4 text-center text-gray-700 dark:text-gray-300">Archivo seleccionado: <span class="font-semibold">{{ $file->getClientOriginalName() }}</span></p>
                    @endif
                    <div class="flex justify-center mt-6">
                        <x-button type="submit" slate label="Importar Costos" :disabled="!$file"/>
                    </div>
                </div>
                <div class="w-full flex flex-col items-center pl-4">
                    <flux:text class="text-left w-full mt-4 mb-9"><b>Estructura del archivo:</b></flux:text>
                    
                    <div style="max-width: 500px; height: 300px; border: 1px solid #ccc; display: flex; align-items: center; justify-content: center; background-color: #f9f9f9;">
                        <img src="{{ asset('images/costos.png') }}" alt="Descripción de la imagen" style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                   <a href="{{ asset('ejemplo/costos.xlsx') }}" download class="mt-6 inline-flex items-center text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200"><i class="fa-solid fa-download mr-2"></i>Descargar Plantilla</a>
                </div>
            </div>
        </form>
    </x-card>
</main>

