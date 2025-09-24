    <x-modal name="proveedorFormModal" wire:model="showModal" max-width="full" persistent>
        <x-card>
            <h3 class="text-lg font-semibold text-gray-600 dark:text-gray-400 mb-4">
                {{ $editingProveedorId ? 'Editar Proveedor' : 'Nuevo Proveedor' }}
            </h3>
            <form wire:submit.prevent="saveProveedor">
                <div class="grid grid-cols-1 gap-4">
                    <x-input label="RIF" placeholder="J000000000" wire:model.defer="rif" />
                    @error('rif') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                    <x-textarea label="Nombre del Proveedor" placeholder="Nombre" wire:model.defer="nombre" rows="4" />
                    @error('nombre') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror

                    <x-input label="Correo Electrónico" placeholder="correo@ejemplo.com" wire:model.defer="correo" type="email" />
                    @error('correo') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                </div>

                <x-slot name="footer">
                    <div class="flex justify-between gap-x-4">
                        <x-button flat slate label="Cancelar" wire:click="closeModal" />
                        <x-button wire:click="saveProveedor" slate label="{{ $editingProveedorId ? 'Guardar Cambios' : 'Guardar Proveedor' }}" />
                    </div>
                </x-slot>
            </form>
        </x-card>
    </x-modal>