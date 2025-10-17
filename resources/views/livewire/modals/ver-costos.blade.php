 {{-- Modal para Ver Precios del Artículo --}}
    <x-modal name="viewPricesModal" wire:model="showPreciosModal" max-width="3xl" persistent>
        <x-card>
            @if ($articuloToViewPrices)
                <h3 class="text-lg font-semibold text-gray-600 dark:text-gray-400 mb-4">
                    {{ $articuloToViewPrices->cod_articulo }} - {{ $articuloToViewPrices->descripcion }}
                </h3>

                <div class="mb-5 flex justify-end">
                    <x-button icon="plus" light slate label="Añadir Costo" wire:click="openAddCostoForm" />
                </div>

                

                <div class="overflow-x-auto">
                    <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                    Costo
                                </th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                    Fecha Desde
                                </th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($costosArticuloToView as $costo)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                        {{ $costo->costo }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                        {{ $costo->desde->format('d/m/Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="#" wire:click="openEditCostoForm({{ $costo->id }})" class="text-gray-600 hover:underline mr-6" title="Editar"><i class="fa-solid fa-pencil"></i></a>
                                        <a href="#" wire:click="confirmDeleteCosto({{ $costo->id }})" class="text-red-600 hover:underline mr-6" title="Eliminar"> <i class="fa-solid fa-trash-can"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                                        No hay historial de costos para este artículo.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($showCostoForm)
                    <div class="bg-gray-100 dark:bg-gray-800 p-4 rounded-lg mb-6">
                        <h4 class="text-md font-semibold text-gray-700 dark:text-gray-300 mb-3">
                            {{ $editingCostoId ? 'Editar Costo' : 'Nuevo Costo' }}
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <x-input label="Costo" placeholder="0.00" type="number" step="0.01" wire:model.defer="newCosto" />
                            <x-input label="Fecha Desde" type="date" wire:model.defer="newFechaDesde" />
                        </div>
                        @error('newCosto') <span class="text-red-500 text-sm block">{{ $message }}</span> @enderror
                        @error('newFechaDesde') <span class="text-red-500 text-sm block">{{ $message }}</span> @enderror
                        <div class="flex justify-end gap-x-2 mt-4">
                            <x-button flat slate label="Cancelar" wire:click="cancelCostoForm" />
                            <x-button slate label="Guardar Cambios" wire:click="saveCosto" />
                        </div>
                    </div>
                @endif

                <x-slot name="footer">
                    <div class="flex justify-end">
                        <x-button flat slate label="Cerrar" wire:click="closePreciosModal" />
                    </div>
                </x-slot>
            @else
                <p class="text-gray-700 dark:text-gray-300">Cargando información del artículo...</p>
            @endif
        </x-card>
    </x-modal>