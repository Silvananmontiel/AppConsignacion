<main>
    @if (session()->has('message'))
        <div class="flex justify-center mb-4">
            <x-alert :title="session('message')" positive class="w-full max-w-md"/>
        </div>
    @endif

    <div>
        <flux:heading size="lg">Listado de Reportes</flux:heading>
        <flux:text class="mt-2"></flux:text>
    </div>

    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div class="overflow-x-auto">
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            N° de Reporte
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Desde 
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Hasta 
                        </th>
                       
                        <th  scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones 
                        </th>
                      
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($reportes as $reporte)
                        <tr>
                            <td class="px-6 py-4 text-center">
                                <div class="text-sm text-gray-900 dark:text-gray-200">{{ $reporte->id }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="text-sm text-gray-900 dark:text-gray-200">{{ $reporte->fecha_desde->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="text-sm text-gray-900 dark:text-gray-200">{{ $reporte->fecha_hasta->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                {{-- Creamos el enlace a la ruta 'listado.sugerencias' pasando el ID del reporte --}}
                                <a href="{{ route('listado.sugerencias', ['reporte' => $reporte->id]) }}" class="text-gray-600 dark:text-gray-400 hover:underline mr-3">
                                  <i class="fa-solid fa-clipboard-list"></i> Ver sugerencias
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                No se encontraron reportes.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">
         
        </div>
    </div>
</main>