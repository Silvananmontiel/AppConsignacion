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
            <x-button icon="arrow-left" flat slate label="Volver a Proveedores" onclick="window.history.back()" />
        </div>

       <div class="mb-4">
    <label for="search" class="sr-only">Buscar</label>
    <div class="relative mt-2 rounded-md shadow-sm flex">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.093l3.69 3.69a.75.75 0 11-1.06 1.06l-3.69-3.69A7 7 0 012 9z" clip-rule="evenodd" />
            </svg>
        </div>
        <input
            type="text"
            id="search"
            wire:model.defer="searchCodigo"
            placeholder="Buscar por código o descripción..."
            class="block w-full rounded-md border-0 py-1.5 pl-10 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6"
        />
        <button type="button" wire:click="search" class="ml-2 px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">
            Buscar
        </button>
    </div>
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
                                    {{-- Botón Reasignar Proveedor --}}
                                    <a href="#" wire:click="openReasignarModal('{{ $articulo->cod_articulo }}')" class="text-gray-600 hover:underline mr-6" title="Reasignar Proveedor"><i class="fa-solid fa-people-arrows"></i></a>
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
    @include('livewire.modals.reasignar-proveedor')

    {{-- Modal de Confirmación para Eliminar Costo --}}
    <x-modal name="deleteCostoConfirmationModal" wire:model="showDeleteCostoConfirmationModal" max-width="lg">
        <x-card>
            <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-gray-200">Confirmar Eliminación</h3>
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