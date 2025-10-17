{{-- NUEVO Modal para Editar Artículo --}}
    <x-modal name="editArticuloModal" wire:model="showEditArticuloModal" max-width="xl" persistent>
        <x-card>
            <h3 class="text-lg font-semibold text-gray-600 dark:text-gray-400 mb-4">
                Editar Artículo: {{ $editingArticulo ? $editingArticulo->cod_articulo : '' }}
            </h3>
            <form wire:submit.prevent="saveArticulo">
                <div class="grid grid-cols-1 gap-4">
                    {{-- Campo Código del Artículo --}}
                    <x-input label="Código del Artículo" placeholder="Código del artículo" wire:model.defer="editingArticuloCodigo" />
                    @error('editingArticuloCodigo') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                    {{-- Campo Descripción del Artículo --}}
                    <x-textarea label="Descripción del Artículo" placeholder="Descripción detallada del artículo" wire:model.defer="editingArticuloDescripcion" rows="3" />
                    @error('editingArticuloDescripcion') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                    {{-- Campo Precio del Artículo (campo 'precio' en tabla 'articulos') --}}
                    {{-- <x-input label="Precio Actual del Artículo" placeholder="0.00" type="number" step="0.01" wire:model.defer="editArticuloPrecio" />
                    @error('editArticuloPrecio') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror --}}
                </div>

                <x-slot name="footer">
                    <div class="flex justify-between gap-x-4">
                        {{-- Botón para cancelar la edición del artículo --}}
                        <x-button flat slate label="Cancelar" wire:click="closeEditArticuloModal" />
                        {{-- Botón para guardar los cambios del artículo --}}
                        <x-button slate label="Guardar Cambios" wire:click="saveArticulo" type="submit" />
                    </div>
                </x-slot>
            </form>
        </x-card>
    </x-modal>