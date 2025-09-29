<main class="p-6">
    {{-- Optional: Session message display --}}
    @if (session()->has('message'))
    <div class="flex justify-center mb-4">
        <x-alert :title="session('message')" positive class="w-full max-w-md"/>
    </div>
    @endif
    @if (session()->has('info'))
    <div class="flex justify-center mb-4">
        <x-alert :title="session('info')" info class="w-full max-w-md"/>
    </div>
    @endif
    <div>
        <flux:heading size="lg">Orden de compra </flux:heading>
        <flux:text class="mt-2">
            Proveedor: COSMETICOS NATURALES DEQUINO, C.A. (+KOTAS) <br>
            Reporte N° 1 <br>
            Del 01/08/2025 al 30/08/2025 <br>
            Tienda: Bello Monte
        </flux:text>
    </div>

    {{-- Sección de Filtros --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        {{-- Filter by Tienda --}}
        <div></div>
        <div></div>
        <div></div>
        <x-select label="Filtrar Articulos:" placeholder="Todos los Articulos" class="w-full" />
    </div> 

    {{-- Filter by Proveedor --}}

    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                    <tr>
                        {{-- Adjusted padding and added centering for the header --}}
                        <th scope="col" class="p-2 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Seleccionar
                        </th>

                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Código
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Artículo
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Ventas
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Stock final
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Reposición
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <tr>
                        {{-- Adjusted padding and added centering for the data cell --}}
                        <td class="p-2 text-center whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            <div class="flex justify-center items-center">
                                <x-checkbox id="size-md" wire:model="model2" value="md" md />
                            </div>
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            02343
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            COSMETICOS NATURALES DEQUINO, C.A. (+KOTAS)	
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            3
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            7
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            3
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            <a href="#" class="text-gray-600 hover:underline">
                                <i class="fa-solid fa-pencil"></i> Editar
                            </a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</main>