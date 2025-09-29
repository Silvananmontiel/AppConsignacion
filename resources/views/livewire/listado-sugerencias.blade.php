<main class="p-6">
{{-- Optional: Session message display --}}
@if (session()->has('message'))
<div class="flex justify-center mb-4">
<x-alert :title="session('message')" positive class="w-full max-w-md"/>
</div>
@endif
@if (session()->has('info'))
<div class="flex justify-center mb-4">
<x-alert :title="session('info')" info class="w-full max-w-md"/>
</div>
@endif

<div>
    <flux:heading size="lg">Administración de Facturas y Reportes</flux:heading>
    <flux:text class="mt-2">
        Visualiza y gestiona los reportes de ventas agrupados por proveedor y tienda.
    </flux:text>
</div>

{{-- Sección de Filtros --}}
<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
    {{-- Estos div vacíos son para alinear el select en la última columna --}}
    <div></div>
    <div></div>
    <div></div>
    <x-select
        label="Proveedor:"
        placeholder="Mostrar todos los proveedores"
        :options="$proveedores"
        option-label="proveedor"
        option-value="id"
        wire:model.live="proveedorFiltro"
    />
</div>

<div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
    <div class="overflow-x-auto">
        <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                <tr>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Reporte N°
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Proveedor 
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Periodo 
                    </th>
                   
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        tienda
                    </th>
                   
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($sugerenciasAgrupadas as $proveedorId => $ventasProveedor)
                    @php
                        // Obtenemos el primer registro para datos comunes (proveedor, reporte, etc.)
                        $ventaEjemplo = $ventasProveedor->first();
                        // Obtenemos la lista de tiendas únicas para este proveedor
                        $tiendas = $ventasProveedor->pluck('tienda')->unique();
                    @endphp
                    <tr class="h-0.5 bg-gray-500"><td colspan="5"></td></tr>  {{-- Fila separadora --}}

                    {{-- Fila principal para Reporte-Proveedor --}}
                    <tr class="bg-gray-100 dark:bg-gray-700 border-t border-gray-300 dark:border-gray-800">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           {{ $reporte->id }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $ventaEjemplo->articulo->proveedor->proveedor }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            Del {{ $reporte->fecha_desde->format('d/m/Y') }} al {{ $reporte->fecha_hasta->format('d/m/Y') }}
                        </td>
                        <td></td> {{-- Columna vacía para 'tienda' en la fila principal --}}
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{-- TODO: Ajustar la ruta cuando esté definida --}}
                            <a class="text-blue-600 dark:text-blue-300 hover:underline mr-2" href="#">
                               <i class="fa-solid fa-file-import"></i> Generar Orden de Compra
                            </a>
                        </td>
                    </tr>

                    {{-- Detalles por Tienda (Filas Anidadas) --}}
                    @foreach ($tiendas as $tienda)
                        <tr class="text-sm text-gray-700 dark:text-gray-300">
                            <td colspan="3"></td> {{-- Columnas vacías para alinear --}}
                            <td class="px-6 py-2 text-end font-semibold">
                                {{ $tienda }}
                            </td>
                            <td class="px-6 py-2 whitespace-nowrap text-center">
                                {{-- TODO: Ajustar la ruta cuando esté definida --}}
                                <a class="text-gray-700 dark:text-gray-300 hover:underline mr-2" title="Ver Sugerencia" href="#">
                                   <i class="fa-solid fa-rectangle-list"></i> Ver Sugerencias
                                </a>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                            No hay reportes de ventas disponibles con los filtros aplicados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

</main>