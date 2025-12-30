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
    <x-select
        label="Reporte:"
        placeholder="Filtrar por reporte"
        :options="$reportesDisponibles"
        option-label="name"
        option-value="id"
        wire:model.live="selectedReporteId"
        class="w-full"
        clearable
        searchable
    />

    <x-select
    label="Mes:"
    placeholder="Mostrar todos los meses"
    option-label="name"
    option-value="id"
    :options="[
        ['id' => 1, 'name' => 'Enero'],
        ['id' => 2, 'name' => 'Febrero'],
        ['id' => 3, 'name' => 'Marzo'],
        ['id' => 4, 'name' => 'Abril'],
        ['id' => 5, 'name' => 'Mayo'],
        ['id' => 6, 'name' => 'Junio'],
        ['id' => 7, 'name' => 'Julio'],
        ['id' => 8, 'name' => 'Agosto'],
        ['id' => 9, 'name' => 'Septiembre'],
        ['id' => 10, 'name' => 'Octubre'],
        ['id' => 11, 'name' => 'Noviembre'],
        ['id' => 12, 'name' => 'Diciembre'],
    ]"
    wire:model.live="selectedMonth"
    class="w-full"
    clearable
    slate
/>
    <x-select
        label="Proveedor:"
        placeholder="Mostrar todos los proveedores"
        option-label="proveedor"
        option-value="id"
        :options="$proveedores"
        wire:model.live="selectedProveedorId"
        class="w-full"
        clearable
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
                        Rif
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Proveedor
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Desde
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Hasta
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        tienda
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Total Proveedor 
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Estado
                    </th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($groupedReports as $item)
                 @if (!$loop->last)
        <tr class="h-0.5 bg-gray-500"><td colspan="9"></td></tr>  {{-- fila vacía de separación --}}
    @endif
                
                    <tr class="bg-gray-100 dark:bg-gray-700 border-t border-gray-300 dark:border-gray-800">{{-- Fila principal para Reporte-Proveedor --}}                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $item['reporte_numero'] }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $item['proveedor_rif'] }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $item['proveedor_nombre'] }}
                        </td>
                        
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $item['fecha_desde'] }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $item['fecha_hasta'] }}
                        </td>
                        <td >

                         </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 font-bold">
                            @if ($item['descuento_aplicado'] > 0)
                                @php
                                    $montoDescuento = $item['subtotal_reporte_proveedor'] - $item['monto_total_reporte_proveedor'];
                                @endphp
                                <div class="text-right">
                                    <span class="text-xs text-gray-500">Subtotal: {{ number_format($item['subtotal_reporte_proveedor'], 2, ',', '.') }}</span><br>
                                    <span class="text-xs text-red-500">Desc ({{ number_format($item['descuento_aplicado'], 2) }}%): -{{ number_format($montoDescuento, 2, ',', '.') }}</span><br>
                                    <hr class="my-1 border-gray-400">
                                    <span class="font-bold">{{ number_format($item['monto_total_reporte_proveedor'], 2, ',', '.') }}</span>
                                </div>
                            @else
                                {{ number_format($item['monto_total_reporte_proveedor'], 2, ',', '.') }}
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{-- Acciones para el total de proveedor-reporte --}}
                            
                            <a class="text-blue-600 hover:underline mr-2" title="Detalles" href="#"
                               wire:click.prevent="viewDetails({{ $item['id_reporte'] }}, {{ $item['id_proveedor'] }})">
                                <i class="fa-solid fa-list"></i>
                            </a>
                            <a class="text-gray-600 hover:underline mr-2" title="Ver Ventas" href="#"
                               wire:click.prevent="viewSales({{ $item['id_reporte'] }}, {{ $item['id_proveedor'] }})">
                                <i class="fa-solid fa-file-invoice"></i>
                            </a>
                            @role('administracion|sistemas')
                            <a class="text-green-700 hover:underline mr-2" title="Subir Comprobante de Pago" 
                               href="{{ route('carga-comprobante', ['reporteId' => $item['id_reporte'], 'proveedorId' => $item['id_proveedor']]) }}">
                                <i class="fa-solid fa-money-check-dollar"></i>
                            </a>
                            @endrole
                            

                            {{-- El botón de descarga de factura principal ahora puede ser para el total consolidado,
                                 pero la descarga por tienda se hará desde VerVentas --}}
                            
                        </td>
                    </tr>
                    {{-- Detalles por Tienda (Filas Anidadas) --}}
                    @foreach ($item['tiendas_details'] as $tiendaDetail)
                        <tr class="text-sm text-gray-700 dark:text-gray-300">
                            <td colspan="6" class=" text-end font-semibold">
                                {{ $tiendaDetail['tienda_nombre'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                @if ($tiendaDetail['descuento_aplicado_tienda'] > 0)
                                    @php
                                        $montoDescuentoTienda = $tiendaDetail['subtotal_tienda'] - $tiendaDetail['monto_total_tienda'];
                                    @endphp
                                    <div class="text-right text-xs">
                                        <span class="text-gray-500">Subtotal: {{ number_format($tiendaDetail['subtotal_tienda'], 2, ',', '.') }}</span><br>
                                        <span class="text-red-500">Desc ({{ number_format($tiendaDetail['descuento_aplicado_tienda'], 2) }}%): -{{ number_format($montoDescuentoTienda, 2, ',', '.') }}</span><br>
                                        <hr class="my-1 border-gray-400">
                                        <span class="font-bold">{{ number_format($tiendaDetail['monto_total_tienda'], 2, ',', '.') }}</span>
                                    </div>
                                @else
                                    {{ number_format($tiendaDetail['monto_total_tienda'], 2, ',', '.') }}
                                @endif
                            </td>
                            <td class="px-6 py-2 whitespace-nowrap text-center">
                                @php
                                    $status = strtolower($tiendaDetail['status_tienda']);
                                    if ($status === 'pendiente' || $status === 'pendientes') {
                                        $colorClass = 'text-yellow-500';
                                    } elseif ($status === 'facturado' || $status === 'facturados') {
                                        $colorClass = 'text-blue-500';
                                    } elseif ($status === 'pagado' || $status === 'pagados' || $status === 'revisados') {
                                        $colorClass = 'text-green-500';
                                    } elseif ($status === 'revisado') {
                                        $colorClass = 'text-red-800';
                                    } else {
                                        $colorClass = 'text-red-500'; // Color por defecto si no coincide
                                    }
                                @endphp
                                <span class="{{ $colorClass }}">
                                    {{ $tiendaDetail['status_tienda'] }}
                                </span>
                            </td>

                            <td class="px-6 py-2 whitespace-nowrap text-center">
                               {{-- Acciones específicas por tienda (ej. descargar factura de esta tienda) --}}
                               
                                @role('administracion')
                                @if(!$tiendaDetail['invoice_exists'])
                                @else
                                <a class="text-green-600 hover:underline mr-2" title="Marcar como Pagado (Tienda)" href="#"
                                       wire:click.prevent="markAsPaidByTienda({{ $item['id_reporte'] }}, {{ $item['id_proveedor'] }}, '{{ $tiendaDetail['tienda_nombre'] }}')">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </a>
                                @endif
                                @endrole
                                
                                    
                            
                                @if(!$tiendaDetail['invoice_exists'])
                                @else
                                <a class="text-gray-600 hover:underline mr-2 @if(!$tiendaDetail['invoice_exists'] || !$tiendaDetail['invoice_path']) opacity-50 cursor-not-allowed @endif" title="Ver Factura (Tienda)" href="{{ $tiendaDetail['invoice_path'] ?? '#' }}" @if($tiendaDetail['invoice_path']) target="_blank" @else onclick="return false;" @endif>
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                @endif
                                @role('administracion|sistemas|compras')
                                @if(!$tiendaDetail['invoice_exists'])
                                @else
                                <a class="text-gray-500 hover:underline mr-2 @if(!$tiendaDetail['invoice_exists']) opacity-50 cursor-not-allowed @endif" title="Descargar Factura de Tienda" href="#"
                                   wire:click.prevent="downloadInvoice({{ $item['id_reporte'] }}, {{ $item['id_proveedor'] }}, '{{ $tiendaDetail['tienda_nombre'] }}')">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                                @endif
                                 @endrole
                                @role('compras|sistemas')
                                @if(!$tiendaDetail['invoice_exists'])
                                @else
                                <a class="text-green-600 hover:underline mr-2"  title="Marcar como Revisado" href="#"
                                   wire:click.prevent="markAsReviewedByTienda({{ $item['id_reporte'] }}, {{ $item['id_proveedor'] }}, '{{ $tiendaDetail['tienda_nombre'] }}')">
                                        <i class="fa-solid fa-circle-check"></i>
                                    </a>
                                @endif
                                @endrole
                                     @role('administracion|sistemas|compras')
                                     @if(!$tiendaDetail['invoice_exists'])
                                @else
                                <a class="text-gray-500 hover:underline  @if(!$tiendaDetail['invoice_exists']) opacity-50 cursor-not-allowed @endif" title="Devolver Factura de Tienda" href="#"
                                    wire:click.prevent="openDevolutionModal({{ $item['id_reporte'] }}, {{ $item['id_proveedor'] }}, '{{ $tiendaDetail['tienda_nombre'] }}')">
                                     <i class="fa-solid fa-arrow-rotate-left"></i>
                                 </a>
                                    @endif
                                  @endrole
                                 
                            </td>
                            
                        </tr>
                        
                        
                    @endforeach
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                            No hay reportes de ventas disponibles con los filtros aplicados.
                        </td>
                    </tr>
                    
                @endforelse
            </tbody>
           
        </table>
    </div>
</div>
<x-modal name="devolutionModal" wire:model="showDevolutionModal" max-width="xl" persistent>
    <x-card title="Devolver Factura">
        <div class="grid grid-cols-1 gap-4">
            <p class="text-gray-600 dark:text-gray-400">
                ¿Estás seguro de que quieres devolver la factura para el Reporte N°{{ $devolutionReporteId }}, Proveedor ID {{ $devolutionProveedorId }} y Tienda "{{ $devolutionTienda }}"?
            </p>
            <x-textarea
                label="Observación de la Devolución"
                placeholder="Escribe aquí el motivo de la devolución..."
                wire:model.live="devolutionObservation"
                rows="5"
            />
            @error('devolutionObservation')
                <span class="text-red-500 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <x-slot name="footer">
            <div class="flex justify-end gap-x-4">
                <x-button flat label="Cancelar" wire:click="closeDevolutionModal" />
                <x-button primary label="Confirmar Devolución" wire:click="processDevolution" />
            </div>
        </x-slot>
    </x-card>
</x-modal>
</main>