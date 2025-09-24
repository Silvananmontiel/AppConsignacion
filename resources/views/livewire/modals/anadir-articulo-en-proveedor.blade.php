{{-- Modal para Añadir Artículo desde la vista de ArticuloProveedores --}}
<x-modal name="addArticuloModal" wire:model="showAddArticuloModal" max-width="xl" persistent>
    <x-card>
        <h3 class="text-lg font-semibold text-gray-600 dark:text-gray-400 mb-4">Añadir Nuevo Artículo</h3>
        <form wire:submit.prevent="saveNewArticulo">
            <div class="grid grid-cols-1 gap-4">
                {{-- Campo Código del Artículo --}}
                <x-input label="Código del Artículo" placeholder="Código del artículo" wire:model.defer="addArticuloCodigo" />
                @error('addArticuloCodigo') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                {{-- Campo Descripción del Artículo --}}
                <x-textarea label="Descripción del Artículo" placeholder="Descripción detallada del artículo" wire:model.defer="addArticuloDescripcion" rows="3" />
                @error('addArticuloDescripcion') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input label="Costo" placeholder="0.00" type="number" step="0.01" wire:model.defer="addArticuloPrecio" />
                        @error('addArticuloPrecio') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <x-input label="Válido Desde" type="date" wire:model.defer="addArticuloFechaDesde" />
                        @error('addArticuloFechaDesde') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <x-slot name="footer">
                <div class="flex justify-between gap-x-4">
                    <x-button flat slate label="Cancelar" wire:click="closeAddArticuloModal" />
                    <button type="button" wire:click="saveNewArticulo">Guardar</button>
                </div>
            </x-slot>
        </form>
    </x-card>
</x-modal>
