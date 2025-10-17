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
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Estado 
                        </th>
                        <th  scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones 
                        </th>
                      
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($reportes as $reporte)
                        <tr wire:key="{{ $reporte->id }}">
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
                                <div class="text-sm text-gray-900 dark:text-gray-200">{{ $reporte->estado }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-center flex items-center justify-center space-x-3">
                                 {{-- Mostrar botón "Configurar" solo si el reporte NO está publicado --}}
                                  @role('sistemas|compras|administracion')
                                @if (!$reporte->is_public)
                                    <a href="{{ route('ajustes', $reporte) }}" class="text-gray-600 dark:text-gray-400 hover:underline mr-3" title="Configurar">
                                        <i class="fa-solid fa-sliders"></i>
                                    </a>
                                @endif
                                 @endrole
                                <a href="{{ route('historial', ['reporte' => $reporte->id]) }}" class="text-gray-600 dark:text-gray-400 hover:underline mr-3" title="Historial de cambios">
                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                </a>
                                 @role('sistemas|compras|administracion')
                                <button wire:click="delete({{ $reporte->id }})" wire:confirm="¿Estás seguro de que quieres eliminar este reporte?" class="text-gray-600 hover:underline cursor-pointer mr-6" title="Eliminar">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                                @if ($reporte->is_public)
                                    <button wire:click="togglePublicStatus({{ $reporte->id }})" class="text-red-500 hover:text-red-700" title="Ocultar">
                                    <i class="fa-solid fa-file-arrow-down"></i>&nbsp;Despublicar
                                    </button>
                                @else
                                    <button wire:click="togglePublicStatus({{ $reporte->id }})" class="text-green-500 hover:text-green-700" title="Publicar">
                                        <i class="fa-solid fa-file-arrow-up"></i>&nbsp;Publicar &nbsp;&nbsp;
                                    </button>
                                @endif
                                 @endrole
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
            {{ $reportes->links() }}
        </div>
    </div>
</main>