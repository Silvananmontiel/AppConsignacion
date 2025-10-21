<main class="p-6">
<div class="bg-white dark:bg-gray-900 shadow-md rounded-lg p-6">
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
    @if ($reporte && $proveedor)
    <div>
         <flux:heading size="lg">Orden de compra </flux:heading>
        
            <flux:text class="mt-2">
                Proveedor: {{ $proveedor->proveedor }} <br>
                Reporte N°: {{ $reporte->id }} <br>
                Del {{ $reporte->fecha_desde->format('d/m/Y') }} al {{ $reporte->fecha_hasta->format('d/m/Y') }} <br>
                Tienda: {{ $tiendaSeleccionada }}
            </flux:text>
       
    </div>

    {{-- Sección de Filtros --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-gray-50 dark:bg-gray-800 rounded-lg shadow-md mt-4">
         <div class="mb-5 flex justify-start items-center ">
                <x-button class="justify-start" icon="arrow-left" flat slate label="Volver a Listado de sugerencias" onclick="window.history.back()" />
            </div>
        <div></div>
        <x-select label="Tienda:" placeholder="Seleccione una tienda" :options="$tiendas" option-label="name"
            option-value="id" wire:model.live="tiendaSeleccionada" class="w-full" />
        <div>
            <x-button icon="arrow-down-tray" slate label="Descargar Orden del Proveedor" wire:click="exportarPdf" spinner="exportarPdf" />
        </div>
    </div> 

         <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-4 items-end justify-items-end bg-white dark:bg-gray-800 rounded-lg shadow-md mt-4">
        {{-- Filter by Tienda --}}
        <div style="width: 85%; height: 85%; overflow: hidden;">
            <?xml version="1.0" encoding="UTF-8"?>
            <svg id="Capa_2" data-name="Capa 2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 839.17 194.98" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                <defs>
                    <style>
                        .cls-1, .cls-2 {
                            stroke-width: 0px;
                        }
                        .cls-2 {
                            fill: #d33c5b;
                        }
                    </style>
                </defs>
                <g id="Capa_1-2" data-name="Capa 1">
                    <path class="cls-1" d="m181.8,147.37c.1,15.84-12.49,28.77-28.14,28.87-15.64.1-28.4-12.66-28.5-28.5l.73-6.68,4.71-43.17c-.08-12.75,10.06-23.14,22.64-23.23,12.59-.08,22.85,10.19,22.93,22.93l4.94,43.58.69,6.2Z"/>
                    <path class="cls-1" d="m306.51,121.02c-1.23-49.45-66.06-49.4-77.72-48.96l-7.12.05c-8.7.06-15.71,7.24-15.65,16.06l.44,69.62c.06,8.81,7.15,15.91,15.85,15.85l7.12-.05c.4,0,.79-.02,1.17-.04,9.62-.35,75.2-4.5,75.92-50.36.03-.36.02-.73.02-1.09,0-.36,0-.72-.04-1.09m-61.62,11.69l-.13-20.39c0-1.43,1.24-2.57,2.63-2.35,7.14,1.08,21.42,1.49,21.49,12.38.07,11.56-14.21,11.5-21.33,12.68-1.4.23-2.65-.89-2.66-2.32"/>
                    <path class="cls-1" d="m49.57,91.26c2.51,2.58,7.08,2.55,9.56-.06l9.39-9.92.13-.15,2.19-2.32c3.98-3.7,9.28-5.95,15.1-5.99,12.53-.08,22.75,10.13,22.82,22.8.03,4.19-.47,6.01-2.36,11.34-7.24,19.54-21.7,67.45-51.29,67.64h-.46c-29.59.2-44.66-47.52-52.14-66.97C.54,102.33.03,100.51,0,96.32c-.08-12.67,10-23.01,22.53-23.09,5.82-.04,11.15,2.14,15.17,5.79l2.22,2.29.13.16,9.51,9.79"/>
                    <path class="cls-2" d="m399.37,158.46c-2.64-2.99-7.72-3.19-10.59-.43l-10.92,10.5-.15.17-2.55,2.45c-4.6,3.9-10.59,6.11-17.04,5.85-13.89-.56-24.68-12.41-24.11-26.46.19-4.64.83-6.64,3.21-12.44,9.04-21.28,27.56-73.62,60.37-72.29l.51.02c32.8,1.33,47.01,54.99,54.29,76.94,1.9,5.98,2.38,8.02,2.19,12.66-.57,14.05-12.28,24.98-26.18,24.42-6.45-.26-12.24-2.96-16.51-7.21l-2.34-2.65-.14-.18-10.03-11.35"/>
                    <path class="cls-2" d="m400,24.41c4.13,16.67-3.85,33.07-17.83,36.64-13.98,3.57-28.65-7.06-32.78-23.73-4.13-16.67,3.85-33.07,17.83-36.64,13.98-3.57,28.65,7.05,32.78,23.72"/>
                    <path class="cls-2" d="m346.8,47.2c11.99,13.35,12.64,32.53,1.44,42.86-11.2,10.32-30,7.87-41.99-5.47-11.99-13.35-12.64-32.53-1.44-42.86,11.2-10.32,30-7.87,41.99,5.47"/>
                    <path class="cls-2" d="m408.44,26.75c-5.39,15.39.7,31.61,13.59,36.23,12.89,4.62,27.71-4.12,33.1-19.51,5.39-15.39-.69-31.61-13.59-36.23-12.89-4.62-27.72,4.12-33.1,19.51"/>
                    <path class="cls-2" d="m449.69,62.04c-10.55,9.73-12.51,24.96-4.36,34.02,8.14,9.06,23.3,8.52,33.85-1.21,10.55-9.73,12.51-24.96,4.36-34.02-8.14-9.06-23.3-8.52-33.85,1.21"/>
                    <path class="cls-1" d="m495.92,89.14c0-3.32.86-6.12,2.59-8.4,1.71-2.29,4.24-3.41,7.58-3.41,2.45,0,4.88.89,7.29,2.68,2.4,1.79,4.03,3.73,4.9,5.82,3.8-2.83,8.03-4.96,12.64-6.38,4.63-1.41,9.08-2.12,13.39-2.12,6.16,0,11.76,1.17,16.81,3.5,5.05,2.35,9.37,5.55,12.94,9.61,3.56,4.06,6.33,8.81,8.31,14.22,1.97,5.43,2.95,11.21,2.95,17.36s-.98,11.95-2.95,17.36c-1.98,5.43-4.75,10.16-8.31,14.24-3.58,4.06-7.89,7.26-12.94,9.61-5.05,2.33-10.64,3.5-16.81,3.5-.98,0-2.21-.15-3.7-.47-1.47-.3-2.89-.68-4.24-1.1-1.35-.44-2.62-.99-3.79-1.67-1.17-.68-1.94-1.38-2.31-2.12v16.43c0,2.35-.45,4.56-1.38,6.66-.92,2.09-2.15,3.91-3.7,5.44-1.53,1.53-3.35,2.77-5.44,3.7-2.09.92-4.31,1.38-6.64,1.38s-4.57-.47-6.66-1.38c-2.09-.93-3.91-2.16-5.44-3.7-1.55-1.53-2.78-3.35-3.7-5.44-.93-2.11-1.38-4.32-1.38-6.66v-88.67Zm54.68,32.88c0-2.83-.92-5.32-2.77-7.47-1.85-2.16-4.2-3.23-7.02-3.23s-5.25,1.07-7.2,3.23c-1.99,2.15-2.96,4.64-2.96,7.47s.98,5.34,2.96,7.49c1.95,2.15,4.36,3.23,7.2,3.23s5.17-1.08,7.02-3.23c1.85-2.15,2.77-4.64,2.77-7.49"/>
                    <path class="cls-1" d="m681.58,120.16c0,1.61-.37,3.22-1.11,4.81-.74,1.59-1.79,2.99-3.14,4.15-1.35,1.17-2.92,2.14-4.71,2.87-1.79.74-3.67,1.11-5.64,1.11-3.32.12-6.43.15-9.32.09-2.9-.06-5.8-.12-8.69-.2-2.9-.06-5.91-.12-9.05-.18-3.14-.06-6.63-.09-10.43-.09.62,1.61,1.47,2.74,2.59,3.41,1.1.68,2.71,1.02,4.8,1.02,1.35,0,2.59-.15,3.7-.47,1.11-.3,2.24-.65,3.41-1.01,1.17-.38,2.41-.71,3.7-1.02,1.29-.3,2.8-.47,4.52-.47,4.18,0,7.85,1.37,10.99,4.07,3.14,2.71,4.72,6.15,4.72,10.34,0,2.82-.9,5.47-2.69,7.94-1.77,2.46-3.91,4.31-6.37,5.55-3.07,1.59-6.58,2.77-10.52,3.5-3.94.74-7.76,1.11-11.46,1.11-6.16,0-11.95-1.17-17.36-3.5-5.41-2.35-10.16-5.55-14.22-9.61-4.06-4.07-7.28-8.81-9.61-14.24-2.34-5.41-3.52-11.2-3.52-17.36s1.17-11.94,3.52-17.36c2.33-5.41,5.55-10.16,9.61-14.22,4.06-4.06,8.81-7.26,14.22-9.61,5.41-2.33,11.2-3.5,17.36-3.5s11.95,1.07,17.36,3.23c5.43,2.15,10.16,5.14,14.22,8.96,4.07,3.82,7.28,8.34,9.61,13.57,2.34,5.23,3.52,10.93,3.52,17.08m-44.71-14.22c-1.73,0-3.23.44-4.52,1.29-1.29.87-2.12,1.97-2.5,3.32h14.04c-.24-1.35-1.08-2.45-2.5-3.32-1.41-.86-2.92-1.29-4.52-1.29"/>
                    <path class="cls-1" d="m683.42,94.13c0-4.93,1.67-8.99,4.99-12.19,3.32-3.2,7.46-4.81,12.37-4.81.99,0,1.73.08,2.22.2v-10.9c0-4.81,1.65-8.9,4.99-12.3,3.32-3.38,7.44-5.07,12.37-5.07,2.33,0,4.59.45,6.74,1.38,2.16.92,4.01,2.15,5.55,3.68,1.53,1.55,2.77,3.4,3.7,5.55.92,2.16,1.38,4.4,1.38,6.75v10.9c.5-.12,1.29-.2,2.41-.2,4.8,0,8.88,1.61,12.28,4.81,3.38,3.2,5.08,7.26,5.08,12.19s-1.7,8.84-5.08,12.1c-3.4,3.26-7.49,4.89-12.28,4.89h-2.41v38.25c0,4.93-1.7,9.05-5.08,12.37-3.38,3.32-7.49,4.99-12.28,4.99s-9.05-1.67-12.37-4.99c-3.34-3.32-4.99-7.44-4.99-12.37v-38.25h-2.22c-4.92,0-9.05-1.62-12.37-4.89-3.32-3.26-4.99-7.31-4.99-12.1"/>
                    <path class="cls-1" d="m761.74,132.36c1.97-2.21,4.06-3.71,6.28-4.52,2.21-.8,4.27-1.19,6.19-1.19s3.62.21,5.17.65c1.53.42,2.67.83,3.41,1.19,1.59.75,3.35,1.94,5.26,3.61,1.91,1.67,3.79,3.26,5.64,4.79,1.85,1.55,3.56,2.72,5.17,3.52,1.59.8,2.89.71,3.88-.27.74-.75.56-1.64-.56-2.69-1.11-1.04-2.09-1.8-2.94-2.3-3.58-1.97-6.6-3.55-9.07-4.72-2.45-1.16-4.61-2.21-6.46-3.13-1.83-.93-3.59-1.82-5.26-2.69-1.65-.86-3.53-2.03-5.64-3.5-4.18-2.83-6.85-6.93-8.03-12.28-1.17-5.37-.35-10.99,2.49-16.91,2.59-5.29,6.5-9.35,11.73-12.19,5.23-2.83,12.72-3.62,22.45-2.39,3.2.36,7.05,1.29,11.55,2.77,4.49,1.47,8.58,3.41,12.28,5.82,3.7,2.4,6.55,5.29,8.6,8.69,2.03,3.38,2.24,7.29.65,11.73-.99,2.71-2.44,4.74-4.34,6.09-1.91,1.37-4,2.16-6.28,2.41-2.28.25-4.55.06-6.84-.56-2.27-.62-4.21-1.59-5.82-2.95-2.09-1.73-4.03-3.4-5.82-4.99-1.79-1.61-3.59-2.47-5.44-2.59-.99-.12-1.85.18-2.58.92s-.38,1.61,1.1,2.59c3.46,2.1,6.49,3.79,9.15,5.08,2.65,1.29,5.44,2.62,8.4,3.97,4.18,1.85,7.94,4.01,11.26,6.46,3.34,2.46,6.01,5.22,8.04,8.22,2.03,3.02,3.26,6.25,3.7,9.7.42,3.46-.29,7.16-2.13,11.09-1.71,3.68-4.12,6.58-7.2,8.67-3.08,2.11-6.4,3.64-9.97,4.61-3.58.99-7.25,1.58-11,1.76-3.76.18-7.11.15-10.06-.09-3.32-.24-6.66-.86-9.98-1.85-3.32-.98-6.43-2.09-9.32-3.32-2.9-1.23-5.46-2.44-7.67-3.61-2.23-1.16-3.82-2.12-4.81-2.86-1.35-.86-2.7-2.09-4.06-3.7-1.35-1.59-2.44-3.38-3.23-5.35-.81-1.97-1.11-4.13-.93-6.46.2-2.35,1.2-4.75,3.05-7.22"/>
                </g>
            </svg>
        </div>
        <div> 
           
            <h1 ><strong>GRUPO VIDAPETS</strong></h1>
        </div>
        <div></div>
        <div>
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-white justify-center dark:bg-gray-800">
                <tr>
                     <td class="px-6 py-2 text-start whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                            <strong>NRO. CONTROL </strong>
                     </td>
                     <td class="px-6 py-2 text-center whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           {{ $numeroControl }}
                     </td>
                </tr>
                <tr>
                     <td class="px-6 py-2 text-start whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           <strong>FECHA:</strong>
                     </td>
                     <td class="px-6 py-2 text-center whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           {{ now()->format('d/m/Y') }}
                     </td>
                </tr>
                <tr>
                     <td class="px-6 py-2 text-start whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           <strong>TIENDA:  </strong>
                     </td>
                     <td class="px-6 py-2 text-center whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           {{-- Aquí puedes poner el nombre legal de la tienda si lo tienes --}}
                           {{ $tiendaSeleccionada }}
                     </td>
                </tr>
            </table>
        </div>
       
    
    
       
    </div> 
   
    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-3">
        <div class="overflow-x-auto">
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
            
            <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-200">
                           NOMBRE Y APELLIDO:
                        </td>
                        <td class="px-6 py-4 text-start whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                          <strong>{{ $proveedor->proveedor }}</strong>
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-gray-200">
                           C.I. o RIF: 
                        </td>
                        <td class="px-6 py-4 text-start whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                          <strong>{{ $proveedor->rif }}</strong>
                        </td>
                    </tr>
            </table>
          
        </div>
    </div>
    <div class="relative h-full flex-1 overflow-hidden justify-end  mt-3">

        <x-button light icon="plus" slate label="Agregar Producto" wire:click="openAddArticuloModal" />
        
    </div>
    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">
           
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-100 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="p-2 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                           ITEM
                        </th>

                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            CODIGO
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                           DESCRIPCION
                        </th>
                        <th scope="col" class="px-6 py-3 text-end text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                           UND
                        </th>
                        <th scope="col" class="px-6 py-3 text-end text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            PRECIO UND
                        </th>
                        <th scope="col" class="px-6 py-3 text-end text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            TOTAL
                        </th>
                      
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($itemsOrden as $item)
                        <tr wire:key="orden-item-{{ $item->id }}">
                            <td class="p-2 text-center whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                               {{ $loop->iteration }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                              {{ $item->cod_articulo }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 ">
                                {{ $item->articulo->descripcion ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-end text-sm text-gray-900 dark:text-gray-200">
                                {{ number_format($item->reposicion, 2, ',', '.') }}
                           
                            <td class="px-6 py-4 whitespace-nowrap text-end text-sm text-gray-900 dark:text-gray-200">
                                {{ number_format($item->costo_unitario, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-end text-sm text-gray-900 dark:text-gray-200">
                               {{ number_format($item->total_item, 2, ',', '.') }}
                            </td>
                            <td>
                            <a href="#" wire:click="confirmDeleteArticulo({{ $item->id }})" class="text-red-600 hover:underline mr-6" title="Eliminar"><i class="fa-solid fa-trash-can"></i></a>

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">
                                No hay artículos en la orden para la tienda seleccionada.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                <tfoot class="bg-gray-100 dark:bg-gray-800">
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-end whitespace-nowrap text-sm font-bold  bg-gray-100 text-gray-900 dark:text-gray-200">
                            SUB-TOTAL
                        
                        <td class="px-6 py-4 text-end whitespace-nowrap text-sm font-bold text-gray-900 dark:text-gray-200">
                           {{ number_format($itemsOrden->sum('total_item'), 2, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-end whitespace-nowrap text-sm font-bold  bg-gray-100 text-gray-900 dark:text-gray-200">
                            TOTAL
                        
                        <td class="px-6 py-4 text-end whitespace-nowrap text-sm font-bold text-gray-900 dark:text-gray-200">
                           {{ number_format($itemsOrden->sum('total_item'), 2, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                           
                        </td>
                    </tr>
                    
                </tfoot>
            </table> 
        </div>
    </div>

    <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700 mt-6">
        <div class="overflow-x-auto">
           
            <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-100 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="p-2 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                          AUTORIZADO POR:
                        </th>

                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                           PAGADO POR:
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                          RECIBIDO POR:
                        </th>
                       
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                       <tr>
                            <td class="p-2 py-14 text-center whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 border-l border-r border-gray-300">
                                <!-- contenido -->
                            </td>

                            <td class="px-6 py-9 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 border-l border-r border-gray-300">
                                <!-- contenido -->
                            </td>

                            <td class="px-6 py-9 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 border-l border-r border-gray-300">
                                <!-- contenido -->
                            </td>
                        </tr>

                </tfoot>
            </table> 
        </div>
    </div>
    @else
        <div class="mt-6 text-center">
            <p class="text-gray-500">Cargando datos de la orden...</p>
        </div>
    @endif

    {{-- MODAL PARA AÑADIR ARTÍCULO --}}
    <x-modal name="addArticuloModal" wire:model="showAddArticuloModal" max-width="6xl" persistent>
        <x-card title="Añadir Artículo a la Orden">
            @if($showAddArticuloModal)
                <div class="space-y-4"> 
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input 
                            wire:model.live.debounce.300ms="searchTermModal" 
                            label="Buscar Artículo" 
                            placeholder="Escribe el código o descripción para filtrar..."
                            icon="magnifying-glass"
                        />
                        <x-select
                            label="Filtrar por:"
                            placeholder="Seleccione una opción"
                            wire:model.live="filtroArticulosModal"
                            :options="[
                                ['id' => 'con_ventas', 'name' => 'Artículos con Ventas > 0'],
                                ['id' => 'sin_stock', 'name' => 'Artículos con Stock Final <= 0']
                            ]"
                            option-value="id"
                            option-label="name"
                            clearable
                        />
                    </div>



                    <div class="overflow-x-auto border rounded-md">
                        <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th class="p-2 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Sel.</th>
                                    <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">Código</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Descripción</th>
                                    <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">Ventas</th>
                                    <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">Stock Final</th>
                                    <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">Reposición</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($articulosDisponibles as $articulo)
                                    <tr wire:key="add-articulo-{{ $articulo->cod_articulo }}">
                                        <td class="p-2 text-center">
                                            <x-checkbox id="check-add-{{ $articulo->cod_articulo }}"
                                                        wire:model.live="articulosSeleccionadosParaAnadir"
                                                        value="{{ $articulo->cod_articulo }}" />
                                        </td>
                                        <td class="px-4 py-2 whitespace-nowrap text-sm">{{ $articulo->cod_articulo }}</td>
                                        <td class="px-4 py-2 whitespace-nowrap text-left text-sm">{{ $articulo->descripcion }}</td>
                                        <td class="px-4 py-2 whitespace-nowrap text-sm">{{ $articulo->info_venta->ventas ?? 0 }}</td>
                                        <td class="px-4 py-2 whitespace-nowrap text-sm">{{ $articulo->info_venta->stock_final ?? 0 }}</td>
                                        <td class="px-4 py-2 whitespace-nowrap text-sm">
                                            <input type="number" min="0" step="1"
                                                   class="w-24 text-center border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"
                                                   wire:model.defer="nuevasReposiciones.{{ $articulo->cod_articulo }}">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">
                                            No hay artículos disponibles para añadir (o que coincidan con la búsqueda).
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <td class="p-2 text-center">
                                        <x-checkbox id="seleccionar-todos-anadir" wire:model.live="seleccionarTodos" />
                                    </td>
                                    <td colspan="5" class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Seleccionar Todos (Página Actual)
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $articulosDisponibles->links(data: ['scrollTo' => false]) }}
                    </div>
                </div>
            @else
                <div class="text-center p-8 text-gray-500">Cargando...</div>
            @endif

            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    <x-button flat label="Cancelar" wire:click="closeAddArticuloModal" />
                    <x-button primary label="Añadir Artículos" wire:click="agregarArticulo" spinner="agregarArticulo" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>

    {{-- MODAL DE CONFIRMACIÓN DE ELIMINACIÓN --}}
    <x-modal name="deleteConfirmationModal" wire:model="showDeleteConfirmationModal" max-width="lg" persistent>
        <x-card title="Confirmar Eliminación">
            <p class="text-gray-600 dark:text-gray-400">¿Estás seguro de que deseas eliminar el artículo "{{ $ordenParaEliminar?->articulo?->descripcion }}" de esta orden de compra?</p>
            <x-slot name="footer">
                <div class="flex justify-end gap-x-4">
                    <x-button flat label="Cancelar" wire:click="$set('showDeleteConfirmationModal', false)" />
                    <x-button negative label="Sí, Eliminar" wire:click="eliminarArticulo" spinner="eliminarArticulo" />
                </div>
            </x-slot>
        </x-card>
    </x-modal>
</main>
</div>
