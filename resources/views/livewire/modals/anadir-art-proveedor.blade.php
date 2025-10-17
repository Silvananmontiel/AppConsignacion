    {{-- Nuevo Modal para Añadir Artículo --}}
    <x-modal name="articuloFormModal" wire:model="showArticuloModal" max-width="full" persistent>
        <x-card>
            <h3 class="text-lg font-semibold text-gray-600 dark:text-gray-400 mb-4">Añadir Nuevo Producto</h3>
            <form wire:submit.prevent="saveArticulo">
                <div class="grid grid-cols-1 gap-4">
                    {{-- Campo Código del Artículo --}}
                    <x-input label="Código del Artículo" placeholder="00001" wire:model.defer="articuloCodigo" />
                    @error('articuloCodigo') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                    {{-- Campo Descripción del Artículo --}}
                    <x-textarea label="Descripción del Artículo:" placeholder="Descripción detallada del artículo" wire:model.defer="articuloDescripcion" rows="3" />
                    @error('articuloDescripcion') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                  <div class="grid grid-cols-2 gap-4">
    <div>
        {{-- Campo Precio del Artículo --}}
        <x-input label="Costo:" placeholder="0.00" type="number" step="0.01" wire:model.defer="articuloPrecio" />
        @error('articuloPrecio') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>
    <div>
        {{-- Campo Fecha Desde (para costo_articulos) --}}
        <x-input label="Válido Desde" type="date" wire:model.defer="articuloFechaDesde" />
        @error('articuloFechaDesde') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
    </div>
</div>

                </div>

                <x-slot name="footer">
                    <div class="flex justify-between gap-x-4">
                        {{-- Botón para cerrar el modal del artículo --}}
                        <x-button flat slate label="Cancelar" wire:click="closeArticuloModal" />
                        {{-- Botón para guardar el artículo --}}
                        <x-button wire:click="saveArticulo" slate label="Guardar" />
                    </div>
                </x-slot>
            </form>
        </x-card>
    </x-modal>