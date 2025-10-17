<main>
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

    <div>
        <flux:heading size="lg">Crear Reporte</flux:heading> {{-- Título --}}
        <flux:text class="mt-2"></flux:text>
    </div>

    {{-- Formulario de Creación de Reporte --}}
    <x-card rounded="3xl" class="mb-6 mt-6">
        <x-card title="Antes de la Carga de Reportes:" class="mt-6 mb-12" padding="large">
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-2 gap-4 p-4">
                <div >
                    <ul class="list-disc list-inside text-sm text-gray-600 dark:text-gray-400">
                        <li>Asegúrese de que los archivos estén en formato Excel (.xlsx) </li>
                        <li>Confirme que el nombre de las hojas de las tiendas estén escritas correctamente y <strong>sin espacios en blanco</strong>.</li>
                        <li>Todos aquiellos articulos no asignados en el sistema se registraán como "Sin Proveedor" durante la carga de los reportes.</li>
                    </ul>
                </div>
                <div >
                   <ul class="list-disc list-inside text-sm text-gray-600 dark:text-gray-400">
                        <li>Verifique que el nombre de las hojas <strong>conincidan</strong> en ambos archivos.</li>
                        <li>Recuerde que los artículos de este reporte tendrán el costo registrado antes de la fecha indicada en "Desde".</li>
                    </ul>
                </div>
            </div>
        </x-card>
        
        <form wire:submit="crearReporte">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-2 gap-4 p-4">
                <div class="pl-50 pr-12">
                    <x-datetime-picker
                        label="Desde"
                        wire:model="fecha_desde"
                        placeholder="Seleccione el día"
                        without-time="true"
                        display-format="DD/MM/YYYY"
                        secondary
                    />
                    @error('fecha_desde') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                </div>
                <div class=" pr-50" >
                    <x-datetime-picker
                        label="Hasta"
                        wire:model="fecha_hasta"
                        placeholder="Seleccione el día"
                        without-time="true"
                        display-format="DD/MM/YYYY"
                        secondary
                    />
                    @error('fecha_hasta') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="flex items-center space-x-2 pl-50 pr-50 mt-6">
                <x-input secondary id="archivo_ventas" type="file" icon="document-text" label="Reporte de Ventas: " wire:model="archivo_ventas">
                    <x-slot name="append">
                        <x-button
                            class="h-full"
                            icon="folder"
                            rounded="rounded-r-md"
                            label="Subir Archivo"
                            secondary
                            flat
                            onclick="document.getElementById('archivo_ventas').click()"
                        />
                    </x-slot>
                </x-input>
                @error('archivo_ventas') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
            </div>
            <div class="flex items-center space-x-2 pr-50 pl-50 mt-8">
                <x-input color="secondary" id="archivo_movimientos" type="file" icon="document-text" label="Reporte de Movimientos:" wire:model="archivo_movimientos">
                    <x-slot name="append">
                        <x-button
                            class="h-full"
                            icon="folder"
                            rounded="rounded-r-md"
                            label="Subir Archivo"
                            secondary
                            flat
                            onclick="document.getElementById('archivo_movimientos').click()"
                        />
                    </x-slot>
                </x-input>
                @error('archivo_movimientos') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror
            </div>
            <div class="flex items-center justify-center space-x-2 pr-50 pl-50 mt-8">
                <x-button type="submit" light icon="document-text" slate label="Crear Reporte" wire:loading.attr="disabled" wire:target="crearReporte, archivo_ventas, archivo_movimientos">
                    <div wire:loading wire:target="crearReporte, archivo_ventas, archivo_movimientos">
                        Procesando...
                    </div>
                </x-button>
            </div>
        </form>
    </x-card>

 
    @push('scripts')
        <script>
            document.addEventListener('livewire:initialized', () => {
                // Escucha el evento para resetear los inputs de archivo
                Livewire.on('reset-file-inputs', () => {
                    document.getElementById('archivo_ventas').value = null;
                    document.getElementById('archivo_movimientos').value = null;
                });

                // El evento 'import-started' ahora es escuchado por Alpine.js directamente
                // No necesitamos una escucha Livewire.on aquí para el polling,
                // ya que Alpine.js lo maneja con @import-started.window
            });
        </script>
    @endpush
</main>
