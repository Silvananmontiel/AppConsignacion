<main class="p-6">
    {{-- Optional: Session message display --}}
    @if (session()->has('message'))
    <div class="flex justify-center mb-4">
    <x-alert :title="session('message')" positive class="w-full max-w-md"/>
    </div>
    @endif
    {{-- Display error messages --}}
    @if (session()->has('error'))
    <div class="flex justify-center mb-4">
    <x-alert :title="session('error')" negative class="w-full max-w-md"/>
    </div>
    @endif

    @if (session()->has('info'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('info')" info class="w-full max-w-md"/>
        </div>
    @endif
         <div>
        <flux:heading size="lg">
            Ventas del Reporte {{ $reporte->id ?? 'N/A' }} para el Proveedor {{ $proveedor->proveedor ?? 'N/A' }}
            @if ($selectedTienda)
                <span class="text-gray-500 dark:text-gray-400"> - Tienda: {{ $selectedTienda }}</span>
            @endif
        </flux:heading>
        <flux:text class="mt-2">
            Detalle de los artículos vendidos con ventas mayores a 0, sus costos y totales.
        </flux:text>
    </div>

    {{-- Sección de Acciones (Adjuntar / Ver / Editar Factura) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        <x-select
            wire:model.live="selectedTienda"
            label="Tienda:"
            placeholder="Selecciona una tienda"
            :options="$tiendas"
            option-label="name"
            option-value="id"
            class="w-full"
            clearable
            wire:key="tienda-select-{{ $reporteId }}-{{ $proveedorId }}-{{ $selectedTienda }}"
        />
        
        <div class="justify-self-beetween">
            @if($selectedTienda)
            <p class="mb-3  text-gray-600 dark:text-gray-400">
                Estado:
                <span class="font-bold
                    @if ($consolidatedSalesStatus === 'Pagado') text-green-600
                    @elseif ($consolidatedSalesStatus === 'Facturado') text-blue-600
                    @elseif ($consolidatedSalesStatus === 'Devuelto') text-red-600
                    @else text-yellow-500 @endif
                ">{{ $consolidatedSalesStatus }}</span>
                {{-- Muestra la observación de devolución si el estado consolidado de ventas es 'Devuelto' --}}
                @if($consolidatedSalesStatus === 'Devuelto' && $displayDevolutionObservation)
                    <br><span class="text-xs "><strong>Obs. Devolución:</strong> {{ $displayDevolutionObservation }}</span>
                @endif
                
            </p>
            {{-- Muestra la fecha de carga de la factura si está disponible --}}
            @if($invoiceUploadTimestamp)
                <p class="mb-3 text-gray-500 dark:text-gray-400 text-xs">
                    Cargado el {{ \Carbon\Carbon::parse($invoiceUploadTimestamp)->format('d/m/Y') }} a las {{ \Carbon\Carbon::parse($invoiceUploadTimestamp)->format('h:i A') }}
                </p>
            @endif
        @endif
            
        </div>

        {{-- Botones de acción para el estado consolidado de ventas --}}
        <div class="flex space-x-2 justify-self-end" wire:key="sales-actions-{{ $reporteId }}-{{ $proveedorId }}-{{ $selectedTienda }}">
            @role('sistemas|administracion')
            <x-button outline positive icon="currency-dollar" label="Pagado" wire:click="markAsPaidByTienda('{{ $selectedTienda }}')" wire:confirm="¿Estás seguro de que quieres marcar todas las ventas de esta tienda como PAGADAS?" />
            <x-button outline warning icon="arrow-uturn-left" label="Devolver" wire:click="openDevolutionModal" />
            @endrole
        </div>

       {{-- Sección de botones según estado consolidado --}}
        @role('proveedor')
<div class="flex space-x-2" wire:key="actions-by-status-{{ $reporteId }}-{{ $proveedorId }}-{{ $selectedTienda }}">
    <div  class="justify-self-left">
      
          
  <x-button outline slate label="Ver Stock Actual" wire:click.prevent="viewDetails" />

    </div>
   @if ($consolidatedSalesStatus === 'Facturado'||$consolidatedSalesStatus === 'Pagado'||$consolidatedSalesStatus === 'revisado')
        {{-- Si está facturado, mostrar solo Ver Factura --}}
        <x-button icon="eye" label="Ver Factura" slate wire:click="viewInvoice" />
        
    @elseif ($consolidatedSalesStatus === 'Devuelto')
        {{-- Si está devuelto, mostrar botón Editar Factura (que ahora abre el modal de subida) --}}
         <x-button icon="eye" label="Ver Factura" slate wire:click="viewInvoice" />
        <x-dropdown>
            <x-slot name="trigger">
                <x-button icon="pencil" label="Editar Factura" outline slate />
            </x-slot>
            <x-dropdown.item icon="document-text" label="Reemplazar PDF" wire:click="openUploadModal('pdf')" />
            <x-dropdown.item icon="camera" label="Reemplazar Imagen" separator wire:click="openUploadModal('image')" />
        </x-dropdown>
        
    @elseif ($consolidatedSalesStatus === 'Pendiente')
        {{-- Si está pendiente, mostrar adjuntar factura, como ya está --}}
        <x-dropdown>
            <x-slot name="trigger">
                <x-button icon="paper-clip" label="Adjuntar Factura" slate />
            </x-slot>
            <x-dropdown.item icon="document-text" label="Adjuntar PDF" wire:click="openUploadModal('pdf')" />
            <x-dropdown.item icon="camera" label="Adjuntar Imagen" separator wire:click="openUploadModal('image')" />
        </x-dropdown>
        
    @else
        {{-- Opcional: otro caso, por ejemplo no mostrar nada --}}
    @endif
</div>
@endrole

        
    </div>

    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-center">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Artículo
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Descripción
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Cantidad
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Monto Unitario
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Monto Total
                        </th>
                        
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($ventasConCostos as $venta)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta['cod_articulo'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta['articulo_descripcion'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $venta['ventas'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ number_format($venta['costo_unitario'], 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ number_format($venta['costo_total_articulo'], 2, ',', '.') }}
                            </td>
                            
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 text-center">
                                No hay ventas mayores a 0 para este proveedor, reporte y tienda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        @php
                            // El subtotal y el total general ya vienen calculados desde el componente.
                            $montoDescuento = 0;
                            if ($descuentoProveedor > 0) {
                                $montoDescuento = $subTotalGeneral - $totalGeneral;
                            }
                        @endphp

                        @if ($descuentoProveedor > 0)
                            <th colspan="4" class="px-6 py-3 text-end text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Subtotal: <br>
                                Descuento ({{ number_format($descuentoProveedor, 2) }}%): <br>
                                <span class="font-bold">Total General:</span>
                            </th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                {{ number_format($subTotalGeneral, 2, ',', '.') }} <br>
                                - {{ number_format($montoDescuento, 2, ',', '.') }} <br>
                                <span class="font-bold">{{ number_format($totalGeneral, 2, ',', '.') }}</span>
                            </th>
                        @else
                        <th colspan="4" class="px-6 py-3 text-end text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Total General:
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            {{ number_format($totalGeneral, 2, ',', '.') }}
                        </th>
                        @endif
                        <th></th> {{-- Columna vacía para el estado y observación --}}
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="mt-6">
        <a href="{{ url()->previous() }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150">
            Volver
        </a>
    </div>

    {{-- Modal para subir factura (asumiendo que está en un archivo separado) --}}
    @include('livewire.modals.subir-factura')

    {{-- Modal de Devolución (como en FacturaAdmin) --}}
    <x-modal name="devolutionModal" wire:model="showDevolutionModal" max-width="xl" persistent>
        <x-card title="Devolver Factura">
            <div class="grid grid-cols-1 gap-4">
                <p class="text-gray-600 dark:text-gray-400">
                    Estás a punto de devolver la factura para la tienda <strong>"{{ $selectedTienda }}"</strong>.
                </p>
                <x-textarea
                    label="Observación de la Devolución"
                    placeholder="Escribe aquí el motivo de la devolución..."
                    wire:model.live="devolutionObservation"
                    rows="4"
                />
            </div>

            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    <x-button flat slate label="Cancelar" wire:click="closeDevolutionModal" />
                    <x-button slate label="Confirmar Devolución" wire:click="processDevolution" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>
</main>
