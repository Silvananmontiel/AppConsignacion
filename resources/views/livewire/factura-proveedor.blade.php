<main class="p-6">
    {{-- Optional: Session message display --}}
    @if (session()->has('message'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('message')" positive class="w-full max-w-md"/>
        </div>
    @endif

    <div>
        <flux:heading size="lg">Reportes por Proveedor</flux:heading>
        <flux:text class="mt-2">
            Consulta los reportes de ventas asociados al proveedor seleccionado.
        </flux:text>
    </div>

    {{-- Sección de Filtros --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        {{-- Estos div vacíos son para alinear el select en la última columna --}}
        <div></div>
        <div></div>
        <div></div>

        {{-- <x-select
            label="Proveedor"
            placeholder="Seleccione un proveedor"
            option-label="proveedor"
            option-value="id"
            :options="$proveedores"
            wire:model.live="selectedProveedorId"
            class="w-full"
            clearable
        /> --}}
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
                            Desde
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Hasta
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Status
                        </th> 
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($reports as $report)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $report['id_reporte'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $report['fecha_desde'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $report['fecha_hasta'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $report['status'] }} {{-- ¡Muestra el status aquí! --}}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{-- Aquí puedes definir las acciones para cada reporte --}}
                                <a class="text-blue-600 hover:underline mr-6" title="Detalles" href="#"
                                   wire:click.prevent="redirectToDetalleFacturas({{ $report['id_reporte'] }})"><i class="fa-solid fa-list"></i></a>
                                <a class="text-gray-600 hover:underline mr-6" title="Ver Ventas" href="#"
                                   wire:click.prevent="redirectToVerVentas({{ $report['id_reporte'] }})"><i class="fa-solid fa-file-invoice"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                                No hay reportes disponibles para el proveedor seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{-- Si tienes un modal para este componente, inclúyelo aquí --}}
    {{-- @include('livewire.modals.factura-proveedor-modal') --}}
</main>