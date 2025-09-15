<main>
    @if (session()->has('message'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('message')" positive class="w-full max-w-md"/>
        </div>
    @endif

    @if ($proveedor)
        <div>
            <flux:heading size="lg">{{ $proveedor->proveedor }}</flux:heading>
            <flux:text class="mt-2">RIF: {{ $proveedor->rif }}</flux:text>
        </div>

        <div class="mb-5 flex justify-end">
            {{-- Puedes añadir un botón para volver a la lista de proveedores si lo deseas --}}
            <x-button icon="arrow-left" flat slate label="Volver a Proveedores" onclick="window.history.back()" />
        </div>

        {{-- Campo de búsqueda --}}
        <div class="mb-4 flex items-center space-x-2">
    {{-- <x-input
        icon="magnifying-glass"
        label="Buscar por Código de Artículo"
        placeholder="Ingrese el código a buscar..."
        wire:model.defer="searchCodigo"
        wire:keydown.enter="search"
        class="flex-grow"
    />
    <x-button
        label="Buscar"
        wire:click="search"
        icon="magnifying-glass"
        slate
    /> --}}
</div>


        <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
            <div class="overflow-x-auto">
                <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Código
                            </th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Descripción
                            </th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Costo Actual
                            </th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($articulos as $articulo)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                    {{ $articulo->cod_articulo }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                    {{ $articulo->descripcion }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                    {{ $articulo->costos->first()->costo ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="#" wire:click="openEditArticuloModal('{{ $articulo->cod_articulo }}')" class="text-gray-600 hover:underline mr-6" title="Editar Artículo"><i class="fa-solid fa-pencil"></i></a>
                                    <a href="#" wire:click="openPreciosModal('{{ $articulo->cod_articulo }}')" class="text-yellow-600 hover:underline mr-6" title="Ver Costos"><i class="fa-solid fa-sack-dollar"></i></a>
                                    <a href="#" wire:click="confirmDeleteArticulo('{{ $articulo->cod_articulo }}')" class="text-red-600 hover:underline mr-6" title="Eliminar Artículo"> <i class="fa-solid fa-trash-can"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                                    No hay artículos registrados para este proveedor.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="text-center text-gray-500 dark:text-gray-400 mt-10">
            Cargando proveedor o proveedor no encontrado...
        </div>
    @endif

    @include('livewire.modals.ver-costos')
    @include('livewire.modals.editar-articulo')
   

    {{-- Modal de Confirmación de Eliminación de Artículo --}}
    <x-modal name="deleteArticuloConfirmationModal" wire:model="showDeleteArticuloConfirmationModal" max-width="lg">
        <x-card>
            <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-gray-200">Confirmar Eliminación de Artículo</h3>
            <p class="text-gray-700 dark:text-gray-300 mb-6">¿Estás seguro de que deseas eliminar este artículo? Esta acción también eliminará todos los registros de costos asociados.</p>
            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    {{-- Botón para cancelar la eliminación --}}
                    <x-button flat slate label="Cancelar" wire:click="cancelDeleteArticulo" />
                    {{-- Botón para confirmar la eliminación --}}
                    <x-button negative label="Eliminar" wire:click="deleteArticulo" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>

    {{-- Modal de Confirmación de Eliminación de Costo --}}
    <x-modal name="deleteCostoConfirmationModal" wire:model="showDeleteCostoConfirmationModal" max-width="lg">
        <x-card>
            <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-gray-200">Confirmar Eliminación de Costo</h3>
            <p class="text-gray-700 dark:text-gray-300 mb-6">¿Estás seguro de que deseas eliminar este registro de costo? Esta acción no se puede deshacer.</p>
            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    <x-button flat slate label="Cancelar" wire:click="cancelDeleteCosto" />
                    <x-button negative label="Eliminar" wire:click="deleteCosto" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>


   
</main>
