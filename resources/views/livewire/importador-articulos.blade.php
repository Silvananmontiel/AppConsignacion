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
        <flux:heading size="lg">Importar Artículos sin Proveedor</flux:heading>
        
    </div>

    <x-card rounded="3xl" class="mb-6">
    {{-- Formulario para la subida de archivos --}}
   <form wire:submit.prevent="import">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start justify-items-center">
        <div class="w-full flex flex-col items-center border-r-2 border-gray-600 dark:border-gray-700">
    <flux:text class="text-left w-full mt-4 mb-9"><b>Subir Archivo:</b></flux:text>
            <div class="mt-8 flex items-center justify-center bg-gray-100 shadow-md dark:bg-secondary-700 rounded-xl h-150 w-72 ">
                <label for="file-upload" class="flex flex-col items-center justify-center w-full h-full cursor-pointer mt-9">
                    <x-icon name="cloud-arrow-up" class="w-16 h-16 text-blue-600 dark:text-gray-100 mt-8 mb-8"/>
                    <p class="text-blue-600 dark:text-gray-100 mb-6">Haz clic aqui para subir un archivo</p>
                    <input type="file" id="file-upload" wire:model="file" class="hidden mb-6" accept=".xlsx,.xls">
                </label>
            </div>
            @if ($file)
                <p class="mt-4 text-center text-gray-700 dark:text-gray-300">Archivo seleccionado: <span class="font-semibold">{{ $file->getClientOriginalName() }}</span></p>
            @endif
            <div class="flex justify-center mt-6">
                <x-button type="submit" slate label="Importar Artículos" :disabled="!$file"/>
            </div>
        </div>
        <div class="w-full flex flex-col items-center">
    <flux:text class="mt-2 mb-3 text-left w-full"><b>Estructura del archivo:</b></flux:text>

            <div style="max-width: 500px; height: 300px; border: 1px solid #ccc; display: flex; align-items: center; justify-content: center;">
                <img src="{{ asset('images/example.png') }}" alt="Descripción de la imagen" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <a href="{{ asset('ejemplo/sin proveedor.xlsx') }}" download class="mt-6 inline-flex items-center text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-200"><i class="fa-solid fa-download mr-2"></i>Descargar Plantilla</a>
        </div>
    </div>
</form>
</x-card>
</main>