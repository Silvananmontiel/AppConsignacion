<x-modal name="descuentoModal" wire:model="showDescuentoModal" max-width="lg" persistent>
    <x-card title="Asignar Descuento al Proveedor">
        @if ($editingDescuentoProveedor)
            <div class="grid grid-cols-1 gap-4">
                <p class="text-gray-600 dark:text-gray-400">
                    Establece el porcentaje de descuento para el proveedor:
                    <strong class="block mt-1">{{ $editingDescuentoProveedor->proveedor }}</strong>
                </p>
                <x-input
                    label="Porcentaje de Descuento (%)"
                    placeholder="Ej: 10.5"
                    type="number"
                    step="0.01"
                    wire:model.defer="descuentoValue"
                />
            </div>
        @endif
        <x-slot name="footer">
            <div class="flex justify-end gap-x-4">
                <x-button flat slate label="Cancelar" wire:click="closeDescuentoModal" />
                <x-button slate label="Guardar Descuento" wire:click="saveDescuento" />
            </div>
        </x-slot>
    </x-card>
</x-modal>
