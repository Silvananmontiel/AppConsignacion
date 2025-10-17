 {{-- Modal  --}}
    <x-modal name="editVentaModal" wire:model="showEditModal" max-width="3xl" persistent>
        <x-card >
            {{-- Contenido del modal solo se muestra si editingVenta está cargado --}}
            @if ($editingVenta)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Información del Producto --}}
                    <div class="col-span-full mb-4">
                        <h3 class=" text-lg font-semibold text-gray-600 dark:text-gray-400"> {{ $editingVenta->cod_articulo }} - {{ $editingVenta->articulo?->descripcion ?? 'Descripción no encontrada' }}</h3>
                        
                        <flux:separator class="mt-4" />
                    </div>
                    {{-- Tabla de Movimientos --}}
                    <div class="col-span-full mb-4">
                        <span class="font-medium ">Movimientos:</span>
                        @if (count($movimientos) > 0)
                            <div class="overflow-x-auto border border-neutral-200 dark:border-neutral-700 rounded-lg mt-3">
                                <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-800">
                                        <tr>
                                            <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tipo Operación</th>
                                            <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Fecha</th>
                                            <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Usuario</th>
                                            <th class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Salidas</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach ($movimientos as $movimiento)
                                            <tr>
                                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento['tipo_operacion'] }}</td>
                                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento['fecha'] ? \Carbon\Carbon::parse($movimiento['fecha'])->format('d/m/Y') : '' }}</td>
                                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento['usuario_profit'] }}</td> {{-- CAMBIO AQUÍ --}}
                                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">{{ $movimiento['salidas'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-sm text-gray-500 dark:text-gray-400">No hay movimientos asociados para este artículo en este reporte.</p>
                        @endif
                    </div>
                
                    <div class="col-span-full mb-4">
                       
                        <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-6 gap-4">
                            <div>
                                <x-input label="Stock Inicial" wire:model.defer="editingVentaData.stock_inicial" type="number" step="1" />
                                @error('editingVentaData.stock_inicial') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-input label="Compras" wire:model.defer="editingVentaData.compras" type="number" step="1" />
                                @error('editingVentaData.compras') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-input label="Entradas" wire:model.defer="editingVentaData.entradas" type="number" step="1" />
                                @error('editingVentaData.entradas') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-input label="Ventas" wire:model.defer="editingVentaData.ventas" type="number" step="1" />
                                @error('editingVentaData.ventas') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-input label="Salidas" wire:model.defer="editingVentaData.salidas" type="number" step="1" />
                                @error('editingVentaData.salidas') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <x-input label="Stock Final" wire:model.defer="editingVentaData.stock_final" type="number" step="1" />
                                @error('editingVentaData.stock_final') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    
                        {{-- Mostrar errores de validación para cada campo --}}
                        @error('editingVentaData.stock_inicial') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        @error('editingVentaData.compras') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        @error('editingVentaData.entradas') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        @error('editingVentaData.ventas') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        @error('editingVentaData.salidas') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                        @error('editingVentaData.stock_final') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>

                <div>
                <x-textarea label="Observación" wire:model.defer="editingVentaData.observacion" placeholder="Por favor ingrese una [translate:observacion del cambio realizado]" required />
                 @error('editingVentaData.observacion') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
            @else
                <p class="text-center text-gray-500 dark:text-gray-400">Cargando datos de la venta...</p>
            @endif

            {{-- Footer del modal con botones de acción --}}
            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    <x-button flat secondary label="Cancelar" wire:click="closeEditModal" />
                    <x-button secondary  label="Guardar Cambios" wire:click="saveVenta" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>