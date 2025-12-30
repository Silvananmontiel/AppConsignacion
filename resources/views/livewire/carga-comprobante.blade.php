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
        <flux:heading size="lg">Carga de Comprobante de Pago </flux:heading>
        <flux:text class="mt-2">
            Reporte N° {{ $reporte->id ?? 'N/A' }} <br> Proveedor: {{ $proveedor->proveedor ?? 'N/A' }}
        </flux:text>
    </div>

    {{-- Seccion de carga --}}
    <div
        class="grid grid-cols-1 sm:grid-cols-1 md:grid-cols-1 lg:grid-cols-1 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
        {{-- Carga del documento  --}}
        <div class="w-full flex flex-col items-center border-r-2 border-gray-200 dark:border-gray-700 pr-4">
            <flux:text class="text-left w-full mt-4 mb-9"><b>Subir Comprobante de Pago para el Proveedor: {{ $proveedor->proveedor ?? 'N/A' }}</b>
            </flux:text>
            <div
                class="mt-2 flex items-center justify-center bg-gray-100 shadow-md dark:bg-secondary-700 rounded-xl h-30 w-full max-w-xs">
                <label for="file-upload" class="flex flex-col items-center justify-center w-full h-full cursor-pointer">
                    <x-icon name="cloud-arrow-up" class="w-16 h-16 text-blue-600 dark:text-gray-100" />
                    <p class="text-blue-600 dark:text-gray-100">Haz clic aquí para subir un archivo</p>
                    <input type="file" id="file-upload" class="hidden" accept=".pdf" wire:model="file">
                </label>
            </div>
            @error('file') <span class="text-red-500 text-sm mt-2">{{ $message }}</span> @enderror
            
            @if ($file)
            <p class="mt-4 text-center text-gray-700 dark:text-gray-300">Archivo seleccionado: <span
                    class="font-semibold">{{ $file->getClientOriginalName() }}</span></p>
            @endif
            
            <div class="flex justify-center mt-6">
                <x-button type="submit" slate label="Cargar Comprobante" wire:click="save" wire:loading.attr="disabled" />
            </div>
        </div>

    </div>

    <div
        class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">

            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col"
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Reporte N°
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Proveedor
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Rif
                        </th>
                        <th scope="col"
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Fecha de la Carga
                        </th>

                        <th scope="col"
                            class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($comprobantes as $comprobante)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $reporte->id }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $proveedor->proveedor }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $proveedor->rif }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            {{ $comprobante->created_at->format('d/m/Y H:i') }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            <a class="text-gray-600 hover:underline mr-6" href="{{ Storage::url($comprobante->file_path) }}" target="_blank"><i class="fa-solid fa-eye"></i>
                                Ver </a>
                            <a class="text-blue-600 hover:underline mr-6" href="{{ Storage::url($comprobante->file_path) }}" download><i
                                    class="fa-solid fa-download"></i> Decargar </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">No hay comprobantes cargados.</td>
                    </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </div>
</main>
