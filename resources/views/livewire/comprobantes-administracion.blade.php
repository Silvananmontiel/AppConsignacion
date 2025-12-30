<main class="p-6">

    {{-- Optional: Session message display --}}
    @if (session()->has('message'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('message')" positive class="w-full max-w-md" />
        </div>
    @endif
    @if (session()->has('info'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('info')" info class="w-full max-w-md" />
        </div>
    @endif

    <div>
        <flux:heading size="lg">Comprobantes de Pago Cargados  </flux:heading>
        {{-- <flux:text class="mt-2">
           Reporte N° 6 <br> Proveedor:
        </flux:text> --}}
    </div>

    <div
        class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        {{-- Estos div vacíos son para alinear el select en la última columna --}}
        <div></div>
        <x-datetime-picker
                        label="Fecha de Carga;"
                        wire:model="fecha_desde"
                        placeholder="Seleccione el día"
                        without-time="true"
                        display-format="DD/MM/YYYY"
                        secondary
                    />
        <x-select label="Reporte:" placeholder="Mostrar todos los Reportes"
            option-label="proveedor" option-value="id"/>
        <x-select label="Proveedor:" placeholder="Mostrar todos los proveedores"
            option-label="proveedor" option-value="id"/>
    </div>


    <div
        class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">

             <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                          Reporte N°
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Proveedor
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Rif
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Fecha de la Carga
                        </th>
                       
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                5
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                Nombre del Proveedor
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                J-95988596
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                15/11/2025
                            </td>
                           
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{-- Aquí puedes definir las acciones para cada reporte --}}
                                <a class="text-gray-600 hover:underline mr-6"  href="#"
                                   ><i class="fa-solid fa-eye"></i> Ver </a>
                                <a class="text-blue-600 hover:underline mr-6"  href="#"
                                   ><i class="fa-solid fa-download"></i> Decargar  </a>
                                <a class="text-red-600 hover:underline mr-6"  href="#"
                                   ><i class="fa-solid fa-trash-can"></i> Eliminar  </a>
                               
                            </td>
                        </tr>
                  
                </tbody>
            </table>
        </div>
    </div>
</main>
