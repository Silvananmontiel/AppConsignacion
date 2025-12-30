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
        <flux:heading size="lg">Comprobantes de Pago Recibidos</flux:heading>
        {{-- <flux:text class="mt-2">
           Reporte N° 6 <br> Proveedor:
        </flux:text> --}}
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
                                15/11/2025
                            </td>
                           
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                {{-- Aquí puedes definir las acciones para cada reporte --}}
                                <a class="text-gray-600 hover:underline mr-6"  href="#"
                                   ><i class="fa-solid fa-eye"></i> Ver </a>
                                <a class="text-blue-600 hover:underline mr-6"  href="#"
                                   ><i class="fa-solid fa-download"></i> Decargar  </a>
                               
                               
                            </td>
                        </tr>
                  
                </tbody>
            </table>
        </div>
    </div>
</main>
