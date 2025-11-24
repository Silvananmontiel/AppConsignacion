<main class="p-6">
    {{-- Mensajes de Sesión --}}
    @if (session()->has('message'))
        <div class="bg-green-100 border border-green-400 text-green-700 dark:bg-green-900 dark:border-green-700 dark:text-green-200 px-4 py-3 rounded relative mt-4"
            role="alert">
            <span class="block sm:inline">{{ session('message') }}</span>
        </div>
    @endif
    @if (session()->has('info'))
        <div class="bg-blue-100 border border-blue-400 text-blue-700 dark:bg-blue-900 dark:border-blue-700 dark:text-blue-200 px-4 py-3 rounded relative mt-4"
            role="alert">
            <span class="block sm:inline">{{ session('info') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 dark:bg-red-900 dark:border-red-700 dark:text-red-200 px-4 py-3 rounded relative mt-4"
            role="alert">
            <span class="block sm:inline">{{ session('error') }}</span>
        </div>
    @endif

    <div>
        <flux:heading size="lg"> Sugerencias de Reposición para {{ $proveedor->proveedor ?? 'N/A' }} -
            {{ $tienda ?? 'N/A' }}</flux:heading>
        <flux:text class="mt-2">
            Selecciona los artículos que deseas incluir en la orden de compra y ajusta las cantidades de reposición.
        </flux:text>
    </div>

    {{-- Sección de Filtros --}}
    <div
        class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        {{-- Estos div vacíos son para alinear el select en la última columna --}}
        <div></div>
        <div></div>
        <div></div>

        <x-select label="Filtrar:" placeholder="Todos los artículos" :options="[
            ['name' => 'Con Ventas', 'id' => 'con_ventas'],
            ['name' => 'Sin Stock Final', 'id' => 'sin_stock'],
            ['name' => 'Solo Seleccionados', 'id' => 'seleccionados'],
        ]" option-label="name"
            option-value="id" wire:model.live="filtroSugerencias" clearable />

    </div>

    <div
        class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col"
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Seleccionar
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Código Artículo
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Descripción
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Ventas
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Stock Final
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider w-40">
                            Reposición
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($this->sugerenciasPaginadas as $venta)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                                <x-checkbox id="sugerencia-{{ $venta->id }}" wire:model.live="articulosSeleccionados"
                                    value="{{ (string) $venta->id }}" sm />
                            </td>
                            <td
                                class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $venta->cod_articulo }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $venta->articulo->descripcion ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $venta->ventas }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $venta->stock_final }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 flex justify-center">
                                <x-input
                                    type="number" 
                                    class="w-24 text-center"
                                    wire:model.live="reposicionQuantities.{{ $venta->id }}" 
                                    min="0" 
                                />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7"
                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                                No hay sugerencias de reposición para esta combinación de proveedor y tienda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        </div>
        <div class="mt-4 mb-3">
            {{ $this->sugerenciasPaginadas->links() }}
        </div>

    </div>
    <div class="mt-6 justify-center sm:flex sm:flex-row-reverse sm:gap-3 flex flex-col">
        <x-button slate  wire:click="generarOrden" label="Confirmar Selección y Generar Orden" />
        <x-button outline  slate  wire:click="closeModal" label="Cancelar" />

        
       
    </div>



</main>
