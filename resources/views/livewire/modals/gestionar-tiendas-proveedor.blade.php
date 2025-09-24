<x-modal name="tiendaAssignmentModal" wire:model="showTiendaAssignmentModal" max-width="2xl" persistent>
    <x-card title="Gestionar Tiendas para Proveedor">
        @if (isset($assigningTiendasProveedor))
            <p class="mb-4 text-gray-700 dark:text-gray-300">
                Selecciona las tiendas que estarán <strong>visibles</strong> para el proveedor: <br> <strong class="mt-3">{{ $assigningTiendasProveedor->proveedor }}</strong>.
                
               
            </p>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 max-h-96 overflow-y-auto p-2 border rounded dark:border-gray-700">
                @forelse ($allTiendas as $tienda)
                    <div class="flex items-center">
                        <x-checkbox
                               id="tienda_{{ str_replace(' ', '_', $tienda) }}"
                               wire:model.live="assignedTiendas"
                               value="{{ $tienda }}"
                               :label="$tienda"
                        />
                    </div>
                @empty
                    <p class="col-span-full text-center text-gray-500">No hay tiendas disponibles.</p>
                @endforelse
            </div>
            <p class="mb-4 text-gray-700 dark:text-gray-300 mt-6">
              
                
                <span class="text-sm text-gray-500 ">
                   Si no se asigna ninguna tienda, el proveedor podrá visualisar <strong>todas las tiendas</strong>. 
                   
                </span>
            </p>
        @else
            <p>Cargando...</p>
        @endif

        <x-slot name="footer">
            <div class="flex justify-end gap-x-4">
                <x-button flat slate label="Cancelar" wire:click="closeGestionarTiendasModal" />
                <x-button slate label="Guardar Cambios" wire:click="saveTiendaAssignments" />
            </div>
        </x-slot>
    </x-card>
</x-modal>
