    <x-modal name="sugerenciasModal" blur="2xl" wire:model="showSugerenciasModal" max-width="max-w-full" persistent>
        <x-card title="Sugerencias de Compra">
            @if ($proveedorSeleccionado && $tiendaSeleccionada)
                <div class="mb-4">
                    <p><strong>Proveedor:</strong> {{ $proveedorSeleccionado->proveedor }}</p>
                    <p><strong>Reporte N°:</strong> {{ $reporte->id }}</p>
                    <p><strong>Tienda:</strong> {{ $tiendaSeleccionada }}</p>
                </div>

                <div
                    class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
                    <div class="overflow-x-auto">
                        <table class="table-auto w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="p-4 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Sel.</th>
                                <th class="px-10 py-4 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Código</th>
                                <th class="px-10 py-4 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Artículo</th>
                                <th class="px-10 py-4 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Ventas</th>
                                <th class="px-10 py-4 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Stock Final</th>
                                <th class="px-10 py-4 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Reposición</th>
                            </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($sugerenciasPaginadas as $sugerencia)
                                    <tr wire:key="sugerencia-modal-{{ $sugerencia->id }}">
                                        <td class="p-2 text-center">
                                            <x-checkbox id="check-{{ $sugerencia->id }}" wire:model.live="articulosSeleccionados" value="{{ $sugerencia->id }}" />
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $sugerencia->cod_articulo }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-left">{{ $sugerencia->articulo->descripcion ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $sugerencia->ventas }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ $sugerencia->stock_final }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <x-number wire:model.live="reposicionQuantities.{{ $sugerencia->id }}" />
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                            No hay registros de ventas para esta selección.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4">
                    {{ $sugerenciasPaginadas->links() }}
                </div>
            @else
                <p>Cargando datos...</p>
            @endif

            <x-slot name="footer">
                <div class="flex justify-between gap-x-4">
                    <x-button flat label="Cancelar" wire:click="closeSugerenciasModal" />
                    <x-button primary label="Generar Orden" wire:click="generarOrden" spinner="generarOrden" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>