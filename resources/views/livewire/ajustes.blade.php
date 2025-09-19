<main>
    @if (session()->has('message'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('message')" positive class="w-full max-w-md"/>
        </div>
    @endif

    <div>
        <flux:heading size="lg">Ajustes para el Reporte N° {{ $reporte->id }}</flux:heading>
        <flux:text class="mt-2">
            Mostrando registros de ventas para el período del {{ $reporte->fecha_desde->format('d/m/Y') }} al {{ $reporte->fecha_hasta->format('d/m/Y') }}.
        </flux:text>
    </div>

    {{-- Sección de Filtros --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-5 gap-4 p-4 items-end">
        <div ></div>
        <div ></div>
        <x-select
            wire:model.live="filtroMovimientos"
            label="Ajustes"
            placeholder="Todos los Productos"
            :options="[['id' => 'Todos los Productos', 'name' => 'Todos los Productos'], ['id' => 'Movimientos', 'name' => 'Movimientos']]"
            option-label="name"
            option-value="id"
        />
        <x-select
            wire:model.live="filtroProveedor"
            label="Proveedor"
            placeholder="Todos los Proveedores"
            :options="$proveedores"
            option-label="name"
            option-value="id"
            class="w-full"
            clearable
        />
        <x-select
            wire:model.live="filtroTienda"
            label="Tienda"
            placeholder="Todas las Tiendas"
            :options="$tiendas"
            option-label="name"
            option-value="id"
            class="w-full"
            clearable
        />
    </div>

    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div class="overflow-x-auto">
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Tienda
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Cod. Artículo
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Descripción
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Stock Inicial
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Compras
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Entradas
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Ventas
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Salidas
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Stock Final
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">

                    @forelse ($ventas as $venta)
                        <tr wire:key="venta-{{ $venta->id }}">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->tienda }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->cod_articulo }}</td>
                            <td class="px-6 py-4 text-left text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->articulo->descripcion ?? 'Descripción no encontrada' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->stock_inicial }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->compras }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->entradas }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->ventas }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->salidas }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $venta->stock_final }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-center">
                                <a href="#" wire:click.prevent="editVenta({{ $venta->id }})" class="text-blue-600 hover:underline mr-3" title="Editar">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                Por favor seleccione un Proveedor.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (!$showPlaceholder)
                    <tfoot class="bg-gray-100 dark:bg-gray-700 font-bold">
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-right text-sm text-gray-900 dark:text-gray-200">Total:</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalStockInicial }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalCompras }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalEntradas }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalVentas }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalSalidas }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalStockFinal }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if ($ventas->hasPages())
            <div class="p-4 border-t border-neutral-200 dark:border-neutral-700">
                {{ $ventas->links() }}
            </div>
        @endif
    </div>

    @include('livewire.modals.modal-ajustes')

</main>