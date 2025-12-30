<main class="p-6">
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
        <flux:heading size="lg">Detalle de Ventas para Reporte N°: {{ $reporte->id ?? 'N/A' }}</flux:heading>
        <flux:text class="mt-2">
            Fecha Desde: {{ $reporte->fecha_desde ? \Carbon\Carbon::parse($reporte->fecha_desde)->format('d/m/Y') : 'N/A' }}
        </flux:text>
        <flux:text class="mt-2">
            Fecha Hasta: {{ $reporte->fecha_hasta ? \Carbon\Carbon::parse($reporte->fecha_hasta)->format('d/m/Y') : 'N/A' }}
        </flux:text>
        <flux:text class="mt-2">
            Proveedor: {{ \App\Models\Proveedor::find($proveedorId)->proveedor ?? 'N/A' }}
        </flux:text>
    </div>

    {{-- Sección de Filtros adicionales --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        <div></div>
        <div></div>
        
        <x-select
            label="Tienda"
            placeholder="Filtrar por tienda"
            option-label="label"
            option-value="value"
            :options="$tiendas->map(fn($t) => ['value' => $t, 'label' => $t])->toArray()"
            wire:model.live="selectedTienda"
            class="w-full"
            clearable
            wire:key="select-tienda-{{ $reporteId }}-{{ $proveedorId }}" {{-- Añadir wire:key --}}
        />

        <x-select
            label="Artículo"
            placeholder="Filtrar por artículo"
            option-label="label"      
            option-value="value"
            :options="$articulosDisponibles"
            wire:model.live="selectedArticuloCod"
            class="w-full"
            clearable
            wire:key="select-articulo-{{ $reporteId }}-{{ $proveedorId }}" 
        />
        
    </div>

    <h3 class="text-lg font-medium text-gray-900 mt-6 mb-4">Ventas de Artículos del Proveedor en este Reporte:</h3>

    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-center">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Tienda
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Artículo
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
                        @role('sistemas|administracion|compras')
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Entradas
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Salidas
                        </th>
                        @endrole
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Ventas
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Stock Final
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($ventas as $venta)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->tienda ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->articulo->cod_articulo ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->articulo->descripcion ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->stock_inicial ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->compras ?? 'N/A' }}
                            </td>
                            @role('sistemas|administracion|compras')
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->entradas ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->salidas ?? 'N/A' }}
                            </td>
                            @endrole
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->ventas ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta->stock_final ?? 'N/A' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ Auth::user() && Auth::user()->hasAnyRole(['sistemas', 'administracion', 'compras']) ? '9' : '7' }}" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                No hay datos de ventas para los filtros aplicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-100 dark:bg-gray-700 font-bold">
                    <tr>
                        <td colspan="3" class="px-6 py-4 text-right text-sm text-gray-900 dark:text-gray-200">Total:</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalStockInicial }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalCompras }}</td>
                        @role('sistemas|administracion|compras')
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalEntradas }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalSalidas }}</td>
                        @endrole
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalVentas }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $totalStockFinal }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $ventas->links() }}
    </div>

    <div class="mt-6">
        <a href="{{ url()->previous() }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150">
            Volver
        </a>
    </div>
</main>