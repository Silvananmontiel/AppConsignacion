<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Reporte;
use App\Models\Proveedor;
use App\Models\Comprobante;
use Illuminate\Support\Facades\Storage;

class CargaComprobante extends Component
{
    use WithFileUploads;

    public $reporteId;
    public $proveedorId;
    public $reporte;
    public $proveedor;
    public $file;

    public function mount($reporteId, $proveedorId)
    {
        $this->reporteId = $reporteId;
        $this->proveedorId = $proveedorId;
        $this->reporte = Reporte::find($reporteId);
        $this->proveedor = Proveedor::find($proveedorId);

        if (!$this->reporte || !$this->proveedor) {
            abort(404, 'Reporte o Proveedor no encontrado.');
        }
    }

    public function save()
    {
        $this->validate([
            'file' => 'required|mimes:pdf|max:10240', // Máximo 10MB, solo PDF
        ]);

        // Guardar archivo en disco 'public'
        $path = $this->file->store('comprobantes/' . $this->reporteId, 'public');

        // Crear registro en base de datos
        Comprobante::create([
            'id_reporte' => $this->reporteId,
            'id_proveedor' => $this->proveedorId,
            'file_path' => $path,
            'file_name' => $this->file->getClientOriginalName(),
            'fecha_carga' => now(),
        ]);

        session()->flash('message', 'Comprobante cargado exitosamente.');
        $this->reset('file');
    }

    public function render()
    {
        // Obtener comprobantes cargados para mostrar en la tabla
        $comprobantes = Comprobante::where('id_reporte', $this->reporteId)
            ->where('id_proveedor', $this->proveedorId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('livewire.carga-comprobante', [
            'comprobantes' => $comprobantes
        ]);
    }
}
