<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Proveedor;
use App\Models\Articulo;
use App\Models\Costo_articulo;
use Illuminate\Support\Collection;

class ArticuloProveedores extends Component
{
    public $proveedorId;
    public $proveedor;
    public $articulos;

    public string $searchCodigo = '';
    public Collection $articulosBuscados;

    // Modal Ver Precios
    public bool $showPreciosModal = false;
    public ?Articulo $articuloToViewPrices = null;
    public Collection $costosArticuloToView;

    // Formulario Añadir/Editar Costo
    public bool $showCostoForm = false;
    public ?int $editingCostoId = null;
    public $newCosto;
    public $newFechaDesde;

    // Modal Editar Artículo
    public bool $showEditArticuloModal = false;
    public ?Articulo $editingArticulo = null;
    public string $editingArticuloDescripcion = '';

    // Modal Confirmación Eliminar Artículo
    public bool $showDeleteArticuloConfirmationModal = false;
    public ?string $articuloToDeleteCodigo = null;

    // Modal Confirmación Eliminar Costo
    public bool $showDeleteCostoConfirmationModal = false;
    public ?int $costoToDeleteId = null;

    // --- PROPIEDADES PARA EL MODAL DE REASIGNACIÓN ---
    public bool $showReasignarModal = false;
    public ?Articulo $articuloToReasignar = null;
    public $newProveedorId = null;
    public array $allProveedores = [];

    public function mount($proveedorId)
    {
        $this->proveedorId = $proveedorId;
        $this->articulosBuscados = collect();
        $this->costosArticuloToView = collect();
        $this->loadProveedorAndArticulos();
    }

    public function loadProveedorAndArticulos()
    {
        $this->proveedor = Proveedor::find($this->proveedorId);

        if (!$this->proveedor) {
            session()->flash('message', 'Proveedor no encontrado.');
            return;
        }

        $this->articulos = Articulo::where('id_proveedor', $this->proveedorId)
            ->with(['costos' => fn($q) => $q->orderBy('desde', 'desc')])
            ->orderBy('cod_articulo', 'asc')
            ->get();
    }

    public function search()
    {
        // Si el campo de búsqueda está vacío, no se muestran resultados filtrados.
        if (empty(trim($this->searchCodigo))) {
            $this->articulosBuscados = collect();
            return;
        }

        // Buscamos en el proveedor actual, filtrando por código o descripción.
        $query = Articulo::query()
            ->where('id_proveedor', $this->proveedorId)
            ->with(['costos' => fn($q) => $q->orderBy('desde', 'desc')]);

        $searchTerm = '%' . trim($this->searchCodigo) . '%';
        $query->where(function ($q) use ($searchTerm) {
            $q->where('cod_articulo', 'like', $searchTerm)
              ->orWhere('descripcion', 'like', $searchTerm);
        });

        $this->articulosBuscados = $query->orderBy('cod_articulo', 'asc')->get();
    }

    public function render()
    {
        // Elige qué lista de artículos mostrar: la de búsqueda o la lista completa.
        $articulosMostrar = $this->articulosBuscados->isNotEmpty() ? $this->articulosBuscados : $this->articulos;

        return view('livewire.articulo-proveedores', [
            'articulos' => $articulosMostrar,
            'proveedor' => $this->proveedor, // <-- Agrega esto
        ]);
    }

    public function updatedSearchCodigo($value)
    {
        $this->search();
    }

    public function openPreciosModal(string $codArticulo)
    {
        $this->articuloToViewPrices = Articulo::where('cod_articulo', $codArticulo)->first();
        if ($this->articuloToViewPrices) {
            $this->costosArticuloToView = $this->articuloToViewPrices->costos()->orderBy('desde', 'desc')->get()->collect();
            $this->showPreciosModal = true;
        }
    }

    public function closePreciosModal()
    {
        $this->showPreciosModal = false;
        $this->reset([
            'articuloToViewPrices', 'showCostoForm',
            'editingCostoId', 'newCosto', 'newFechaDesde',
        ]);
        $this->resetValidation();
    }

    public function openAddCostoForm()
    {
        $this->reset(['editingCostoId', 'newCosto', 'newFechaDesde']);
        $this->resetValidation();
        $this->showCostoForm = true;
    }

    public function openEditCostoForm(int $costoId)
    {
        $costo = Costo_articulo::find($costoId);
        if ($costo) {
            $this->editingCostoId = $costo->id;
            $this->newCosto = $costo->costo;
            $this->newFechaDesde = $costo->desde->format('Y-m-d');
            $this->showCostoForm = true;
        }
    }

    public function cancelCostoForm()
    {
        $this->showCostoForm = false;
        $this->reset(['editingCostoId', 'newCosto', 'newFechaDesde']);
        $this->resetValidation();
    }

    public function saveCosto()
    {
        $this->validate([
            'newCosto' => 'required|numeric|min:0',
            'newFechaDesde' => 'required|date',
        ]);

        if ($this->editingCostoId) {
            $costo = Costo_articulo::find($this->editingCostoId);
            if ($costo) {
                $costo->update([
                    'costo' => $this->newCosto,
                    'desde' => $this->newFechaDesde,
                ]);
                session()->flash('message', 'Costo actualizado exitosamente.');
            }
        } else {
            Costo_articulo::create([
                'cod_articulo' => $this->articuloToViewPrices->cod_articulo,
                'costo' => $this->newCosto,
                'desde' => $this->newFechaDesde,
            ]);
            session()->flash('message', 'Nuevo costo agregado exitosamente.');
        }

        $this->costosArticuloToView = $this->articuloToViewPrices->costos()->orderBy('desde', 'desc')->get()->collect();
        $this->cancelCostoForm();
    }

    public function confirmDeleteCosto(int $costoId)
    {
        $this->costoToDeleteId = $costoId;
        $this->showDeleteCostoConfirmationModal = true;
    }

    public function cancelDeleteCosto()
    {
        $this->costoToDeleteId = null;
        $this->showDeleteCostoConfirmationModal = false;
    }

    public function deleteCosto()
    {
        if ($this->costoToDeleteId) {
            Costo_articulo::destroy($this->costoToDeleteId);
            session()->flash('message', 'Costo eliminado exitosamente.');
            $this->costosArticuloToView = $this->articuloToViewPrices->costos()->orderBy('desde', 'desc')->get()->collect();
        }
        $this->cancelDeleteCosto();
    }

    public function openEditArticuloModal(string $codArticulo)
    {
        $this->editingArticulo = Articulo::where('cod_articulo', $codArticulo)->first();
        if ($this->editingArticulo) {
            $this->editingArticuloDescripcion = $this->editingArticulo->descripcion;
            $this->showEditArticuloModal = true;
        }
    }

    public function closeEditArticuloModal()
    {
        $this->showEditArticuloModal = false;
        $this->reset(['editingArticulo', 'editingArticuloDescripcion']);
        $this->resetValidation();
    }

    public function saveArticulo()
    {
        if (!$this->editingArticulo) return;

        $this->validate([
            'editingArticuloDescripcion' => 'required|string|max:500',
        ]);

        $this->editingArticulo->update([
            'descripcion' => $this->editingArticuloDescripcion,
        ]);

        session()->flash('message', 'Artículo actualizado exitosamente.');
        $this->closeEditArticuloModal();
        $this->loadProveedorAndArticulos();
    }

    public function confirmDeleteArticulo(string $codArticulo)
    {
        $this->articuloToDeleteCodigo = $codArticulo;
        $this->showDeleteArticuloConfirmationModal = true;
    }

    public function cancelDeleteArticulo()
    {
        $this->articuloToDeleteCodigo = null;
        $this->showDeleteArticuloConfirmationModal = false;
    }

    public function deleteArticulo()
    {
        if ($this->articuloToDeleteCodigo) {
            $articulo = Articulo::where('cod_articulo', $this->articuloToDeleteCodigo)->first();
            if ($articulo) {
                $articulo->costos()->delete();
                $articulo->delete();
                session()->flash('message', 'Artículo y sus costos asociados eliminados exitosamente.');
            }
        }
        $this->cancelDeleteArticulo();
        $this->loadProveedorAndArticulos();
    }

    /**
     * Abre el modal para reasignar un proveedor a un artículo.
     *
     * @param string $codArticulo
     */
    public function openReasignarModal(string $codArticulo)
    {
        $this->articuloToReasignar = Articulo::with('proveedor')->where('cod_articulo', $codArticulo)->first();

        if ($this->articuloToReasignar) {
            // Cargar todos los proveedores excepto el actual
            $this->allProveedores = Proveedor::where('id', '!=', $this->articuloToReasignar->id_proveedor)
                                             ->orderBy('proveedor')
                                             ->get()
                                             ->toArray();
            $this->newProveedorId = null; // Resetear selección previa
            $this->resetValidation();
            $this->showReasignarModal = true;
        }
    }

    /**
     * Cierra el modal de reasignación.
     */
    public function closeReasignarModal()
    {
        $this->showReasignarModal = false;
        $this->reset(['articuloToReasignar', 'newProveedorId', 'allProveedores']);
    }

    /**
     * Ejecuta la reasignación del proveedor.
     */
    public function reasignarProveedor()
    {
        $this->validate([
            'newProveedorId' => 'required|exists:proveedores,id',
        ], [
            'newProveedorId.required' => 'Debes seleccionar un nuevo proveedor.',
            'newProveedorId.exists' => 'El proveedor seleccionado no es válido.',
        ]);

        if ($this->articuloToReasignar) {
            $this->articuloToReasignar->id_proveedor = $this->newProveedorId;
            $this->articuloToReasignar->save();

            session()->flash('message', '¡Artículo reasignado al nuevo proveedor exitosamente!');
            
            $this->closeReasignarModal();

            // Refrescar la lista de artículos para que el artículo reasignado desaparezca de la vista actual
            $this->loadProveedorAndArticulos();
        }
    }
}