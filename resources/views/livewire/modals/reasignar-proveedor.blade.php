{{-- Modal para Reasignar Proveedor --}}
<x-modal name="reasignarProveedorModal" wire:model="showReasignarModal" max-width="lg" persistent>
    <x-card>
        @if ($articuloToReasignar)
            <h3 class="text-lg font-semibold text-gray-600 dark:text-gray-400 mb-4">
                Reasignar Proveedor para: <span class="font-bold">{{ $articuloToReasignar->cod_articulo }} - {{ $articuloToReasignar->descripcion }}</span>
            </h3>

            <div class="space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Proveedor Actual: <span class="font-semibold">{{ $articuloToReasignar->proveedor->proveedor }}</span>
                </p>

                <x-select
                    label="Nuevo Proveedor"
                    placeholder="Seleccione un nuevo proveedor"
                    wire:model.live="newProveedorId"
                    :options="$allProveedores"
                    option-label="proveedor"
                    option-value="id"
                    class="w-full"
                />
                @error('newProveedorId') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            </div>

            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    <x-button flat slate label="Cancelar" wire:click="closeReasignarModal" />
                    <x-button slate label="Reasignar" wire:click="reasignarProveedor" />
                </div>
            </x-slot>
        @endif
    </x-card>
</x-modal>
