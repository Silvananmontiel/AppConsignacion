<main>
    {{-- Mensajes de sesión --}}
    @if (session()->has('message'))
        <div class="flex justify-center mb-4">
            {{-- Utiliza x-alert para mostrar mensajes de sesión --}}
            <x-alert :title="session('message')" positive class="w-full max-w-md"/>
        </div>
    @endif

    <div>
        <flux:heading size="lg">Proveedores</flux:heading> {{-- Título --}}
        <flux:text class="mt-2"></flux:text>
    </div>
@role('sistemas|compras')
   
       {{-- Sección de Filtros y Acciones --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 items-end justify-items-between bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        {{-- Buscador --}}
        <div class="w-full">
            <x-input
                icon="magnifying-glass"
                label="Buscar"
                placeholder="Buscar por nombre, RIF o correo..."
                wire:model.live.debounce.300ms="search"
            />
        </div>
    

        {{-- Botón para abrir el modal de creación --}}
        <div class="flex justify-end w-full">
            <x-button icon="plus" light slate label="Añadir Proveedor" wire:click="openModal" />
        </div>
    </div><br>
 
@endrole
    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div class="overflow-x-auto">
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Rif
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Nombre
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    {{-- Itera sobre los proveedores y los muestra en la tabla --}}
                    @foreach ($proveedores as $proveedor)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $proveedor->rif }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{ $proveedor->proveedor }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                {{-- Iconos de acciones (Ver, Editar, Añadir al carrito, Eliminar) --}}
                                {{-- En resources/views/livewire/proveedores.blade.php --}}
<a href="{{ route('proveedores.articulos', ['proveedorId' => $proveedor->id]) }}" class="text-gray-600 hover:underline mr-6" title="Ver Artículos">
    <i class="fa-solid fa-eye"></i>
</a>
                                  @role('administracion|sistemas|compras')
                                {{-- Botón de Editar: Llama a openModal con el ID del proveedor --}}
                                <a href="#" wire:click="openModal({{ $proveedor->id }})" class="text-gray-600 hover:underline mr-6" title="Editar"><i class="fa-solid fa-user-pen"></i></a>
                                {{-- Botón de Añadir al carrito: Llama a openArticuloModal con el ID del proveedor --}}
                                <a href="#" wire:click="openArticuloModal({{ $proveedor->id }})" class="text-gray-600 hover:underline mr-6" title="Añadir Producto"><i class="fa-solid fa-cart-plus"></i></a>
                                {{-- Botón de añadir descuento--}}
                                <a href="#" wire:click="openDescuentoModal({{ $proveedor->id }})" class="text-gray-600 hover:underline mr-6" title="Agregar Descuento"><i class="fa-solid fa-tags"></i></a>
                                {{-- Botón de añadir tienda al proveedor--}}
                                <a href="#" wire:click.prevent="openGestionarTiendasModal({{ $proveedor->id }})" class="text-gray-600 hover:underline mr-6" title="Gestionar Tiendas"><i class="fa-solid fa-shop"></i></a>
                                {{-- Botón de Eliminar: Llama a confirmDelete con el ID del proveedor --}}
                                <a href="#!" wire:click="confirmDelete({{ $proveedor->id }})" class="text-red-600 hover:underline mr-6" title="Eliminar"><i class="fa-solid fa-trash-can"></i></a>
                                @endrole
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4">
            {{-- Aquí puedes agregar paginación si la necesitas --}}
        </div>
    </div>

    @include('livewire.modals.nuevo-proveedor')
    @include('livewire.modals.anadir-art-proveedor')
    @include('livewire.modals.gestionar-tiendas-proveedor')
    @include('livewire.modals.asignar-descuento-proveedor')
    <x-modal name="deleteConfirmationModal" wire:model="showDeleteConfirmationModal" max-width="lg" persistent>
        <x-card>
            <h3 class="text-xl font-bold mb-4 text-gray-800 dark:text-gray-200">Confirmar Eliminación</h3>
            <p class="text-gray-700 dark:text-gray-300 mb-6">¿Estás seguro de que deseas eliminar este proveedor? </p>
            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    {{-- Botón para cancelar la eliminación --}}
                    <x-button flat slate label="Cancelar" wire:click="cancelDelete" />
                    {{-- Botón para confirmar la eliminación --}}
                    <x-button negative label="Sí, Eliminar" wire:click="deleteProveedor" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>


</main>
