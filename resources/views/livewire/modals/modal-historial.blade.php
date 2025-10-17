{{-- Modal de Visualización (WireUI x-modal con x-card) --}}
<x-modal name="viewHistorialModal" wire:model="showViewModal" max-width="4xl">
    <x-card>
        @if ($viewingRecord)
            <div class="space-y-6">
                <div class="border-b pb-4">
                    <h3 class="text-lg font-semibold text-gray-600 dark:text-gray-400">
                        {{ $viewingRecord->cod_articulo }} - {{ $viewingRecord->articulo?->descripcion ?? 'Descripción no encontrada' }}
                    </h3>
                    
                </div>

                <div class="col-span-full mt-6 mb-4">
                    <span class="font-medium">Movimientos:</span>
                    @if ($viewingRecord->movimientos && $viewingRecord->movimientos->count() > 0)
                        <div class="overflow-x-auto border border-neutral-200 dark:border-neutral-700 rounded-lg mt-3">
                            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-800">
                                    <tr>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tipo Operación</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Fecha</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Usuario</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Cantidad</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Observación</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($viewingRecord->movimientos as $movimiento)
                                        <tr>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento->tipo_operacion ?? 'N/A' }}</td>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento->fecha_movimiento ? \Carbon\Carbon::parse($movimiento->fecha_movimiento)->format('d/m/Y') : '' }}</td>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento->usuario ?? 'N/A' }}</td> {{-- Asumo que la columna es 'usuario' o 'usuario_profit' --}}
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento->cantidad ?? 0 }}</td> {{-- Asumo que la columna es 'cantidad' --}}
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento->observacion ?? 'N/A' }}</td> {{-- Asumo que la columna es 'observacion' --}}
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">No se encontraron movimientos asociados.</p>
                    @endif
                </div>

                <div class="grid gap-x-8 gap-y-4">
                    <span class="font-medium mt-6">Cambios:</span>
                    @if ($currentVenta)
                        <table class="w-full text-center text-gray-700 dark:text-gray-300 text-sm">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th class="px-2 py-2">Stock Inicial</th>
                                    <th class="px-2 py-2">Compras</th>
                                    <th class="px-2 py-2">Entradas</th>
                                    <th class="px-2 py-2">Ventas</th>
                                    <th class="px-2 py-2">Salidas</th>
                                    <th class="px-2 py-2">Stock Final</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Anterior</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $viewingRecord->stock_inicial_anterior ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $viewingRecord->compras_anterior ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $viewingRecord->entradas_anterior ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $viewingRecord->ventas_anterior ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $viewingRecord->salidas_anterior ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $viewingRecord->stock_final_anterior ?? 0 }}</td>
                                </tr>
                                <tr>
                                    <td>Actual</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $currentVenta->stock_inicial ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $currentVenta->compras ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $currentVenta->entradas ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $currentVenta->ventas ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $currentVenta->salidas ?? 0 }}</td>
                                    <td class="px-2 py-2 font-medium  text-gray-600 dark:text-gray-400">{{ $currentVenta->stock_final ?? 0 }}</td>
                                </tr>
                            </tbody>
                        </table>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">No se encontraron valores de venta actuales para comparación.</p>
                    @endif
                </div>

                {{-- Observación del Ajuste --}}
                <div class="mt-6">
                    @if($viewingRecord->observacion)
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            <span class="font-semibold">Observación del Ajuste:</span> {{ $viewingRecord->observacion }}
                        </p>
                    @endif
                </div>
            </div>
        @else
            <div class="flex justify-center items-center h-48">
                <p class="text-center text-gray-500 dark:text-gray-400">Cargando datos del historial...</p>
            </div>
        @endif

        <x-slot name="footer">
            <div class="flex justify-end gap-x-4">
                <x-button flat secondary label="Cerrar" wire:click="closeViewModal" />
            </div>
        </x-slot>
    </x-card>
</x-modal>