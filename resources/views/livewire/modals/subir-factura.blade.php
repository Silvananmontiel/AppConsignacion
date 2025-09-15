{{-- Modal para Subir Factura --}}
    <x-modal name="uploadInvoiceModal" wire:model.defer="showUploadModal">
        <x-card title="Adjuntar Factura">
            <div class="grid grid-cols-1 gap-4">
                <div class="flex items-center space-x-2">
                    <x-input
                        secondary
                        id="invoice_file_input"
                        type="file"
                        icon="document-text"
                        label="Factura:"
                        wire:model="invoiceFile"
                        accept="@if($fileTypeSelection === 'pdf') .pdf @else image/* @endif"
                    >
                        <x-slot name="append">
                            <x-button
                                class="h-full"
                                icon="folder"
                                rounded="rounded-r-md"
                                label="Seleccionar Archivo"
                                slate
                                flat
                                onclick="document.getElementById('invoice_file_input').click()"
                            />
                        </x-slot>
                    </x-input>
                </div>
                @error('invoiceFile') <span class="text-red-500 text-sm mt-1">{{ $message }}</span> @enderror

            </div>

            <x-slot name="footer" class="flex justify-end gap-x-4">
                <x-button flat slate label="Cancelar" x-on:click="close" />
                <x-button  slate label="Subir Factura" wire:click="uploadInvoice" />
            </x-slot>
        </x-card>
    </x-modal>