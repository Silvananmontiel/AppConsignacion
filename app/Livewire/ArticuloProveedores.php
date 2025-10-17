<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Proveedor;
use App\Models\Articulo;
use App\Models\Costo_articulo;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;

class ArticuloProveedores extends Component
{
    public $proveedorId;
    public $proveedor;

    public string $searchCodigo = '';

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
    public string $editingArticuloCodigo = '';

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

    // --- PROPIEDADES PARA EL MODAL DE AÑADIR ARTÍCULO ---
    public bool $showAddArticuloModal = false;
    public string $addArticuloCodigo = '';
    public string $addArticuloDescripcion = '';
    public $addArticuloPrecio = '';
    public $addArticuloFechaDesde = '';

    public function mount($proveedorId)
    {
        $this->proveedorId = $proveedorId;
        $this->costosArticuloToView = collect();
        $this->proveedor = Proveedor::find($this->proveedorId);

        if (!$this->proveedor) {
            session()->flash('message', 'Proveedor no encontrado.');
        }
    }

    public function search()
    {
        // Este método ahora solo sirve para el `wire:keydown.enter`.
        // La búsqueda real se hace en `render()` gracias a `wire:model.live`.
        // No necesita hacer nada, pero lo mantenemos por si se quiere añadir lógica específica al presionar Enter.
    }

    public function render()
    {
        // La lógica de búsqueda ahora está directamente en el método render.
        $query = Articulo::query()
            ->where('id_proveedor', $this->proveedorId)
            ->with(['costos' => fn($q) => $q->orderBy('desde', 'desc')]);

        // Si hay un término de búsqueda, aplicamos el filtro.
        if (trim($this->searchCodigo)) {
            $searchTerm = '%' . trim($this->searchCodigo) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('cod_articulo', 'like', $searchTerm)
                  ->orWhere('descripcion', 'like', $searchTerm);
            });
        }

        $articulos = $query->orderBy('cod_articulo', 'asc')->get();

        return view('livewire.articulo-proveedores', [
            'articulos' => $articulos,
            'proveedor' => $this->proveedor,
        ]);
    }

    public function updatedSearchCodigo($value)
    {
        $this->search();
    }

    /**
     * Refresca la lista de artículos después de una acción (crear, editar, eliminar).
     */
    private function refreshArticulos()
    {
        // No es necesario hacer nada aquí, `render()` se encargará de recargar los datos.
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
            'newFechaDesde' => [
                'required',
                'date',
                Rule::unique('costo_articulos', 'desde')
                    ->where('cod_articulo', $this->articuloToViewPrices->cod_articulo)
                    ->ignore($this->editingCostoId, 'id')
            ],
        ], [
            'newFechaDesde.unique' => 'Ya existe un costo para este artículo con la misma fecha "Desde".'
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
            $this->editingArticuloCodigo = $this->editingArticulo->cod_articulo;
            $this->showEditArticuloModal = true;
        }
    }

    public function closeEditArticuloModal()
    {
        $this->showEditArticuloModal = false;
        $this->reset(['editingArticulo', 'editingArticuloDescripcion', 'editingArticuloCodigo']);
        $this->resetValidation();
    }

    public function saveArticulo()
    {
        if (!$this->editingArticulo) return;

        $this->validate([
            'editingArticuloDescripcion' => 'required|string|max:500',
            'editingArticuloCodigo' => [
                'required', 'string', 'min:5', 'max:50',
                'unique:articulos,cod_articulo,' . $this->editingArticulo->id
            ],
        ]);

        $this->editingArticulo->update([
            'descripcion' => $this->editingArticuloDescripcion,
            'cod_articulo' => $this->editingArticuloCodigo,
        ]);

        session()->flash('message', 'Artículo actualizado exitosamente.');
        $this->closeEditArticuloModal();
        $this->refreshArticulos();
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

    /**
     * Reassigns the article to the default supplier (ID 43) instead of deleting it.
     */
    public function deleteArticulo()
    {
        if ($this->articuloToDeleteCodigo) {
            // Cargar el artículo con sus relaciones de ventas y movimientos
            $articulo = Articulo::with(['ventas', 'movimientos'])->where('cod_articulo', $this->articuloToDeleteCodigo)->first();

            if ($articulo) {
                // Verificar si el artículo tiene registros en ventas o movimientos
                $hasHistory = $articulo->ventas->isNotEmpty() || $articulo->movimientos->isNotEmpty();

                if ($hasHistory) {
                    // Si tiene historial, solo se reasigna al proveedor 43
                    if ($articulo->id_proveedor == 43) {
                        session()->flash('message', 'Este artículo ya pertenece al proveedor por defecto y tiene historial.');
                    } else {
                        $articulo->update(['id_proveedor' => 43]);
                        session()->flash('message', 'Artículo con historial ha sido reasignado exitosamente.');
                    }
                } else {
                    // Si no tiene historial, se elimina permanentemente
                    $articulo->costos()->delete(); // Eliminar costos asociados
                    $articulo->delete(); // Eliminar el artículo
                    session()->flash('message', 'Artículo sin historial ha sido eliminado permanentemente.');
                }
            } else {
                session()->flash('message', 'Error: Artículo no encontrado.');
            }
        }
        $this->cancelDeleteArticulo();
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
            $this->refreshArticulos();
        }
    }

    /**
     * Abre el modal para añadir un nuevo artículo.
     */
    public function openAddArticuloModal()
    {
        $this->reset(['addArticuloCodigo', 'addArticuloDescripcion', 'addArticuloPrecio', 'addArticuloFechaDesde']);
        $this->resetValidation();
        $this->showAddArticuloModal = true;
    }

    /**
     * Cierra el modal para añadir un nuevo artículo.
     */
    public function closeAddArticuloModal()
    {
        $this->showAddArticuloModal = false;
        $this->reset(['addArticuloCodigo', 'addArticuloDescripcion', 'addArticuloPrecio', 'addArticuloFechaDesde']);
    }

    /**
     * Guarda el nuevo artículo en la base de datos.
     */
    public function saveNewArticulo()
    {
        $this->validate([
            'addArticuloCodigo' => 'required|string|min:5|max:50|unique:articulos,cod_articulo',
            'addArticuloDescripcion' => 'required|string|max:500',
            'addArticuloPrecio' => 'required|numeric|min:0',
            'addArticuloFechaDesde' => 'required|date',
        ], [
            'addArticuloCodigo.required' => 'El Código de Artículo es obligatorio.',
            'addArticuloCodigo.min' => 'El Código de Artículo debe tener al menos :min caracteres.',
            'addArticuloCodigo.unique' => 'Ya existe un artículo con este código.',
            'addArticuloDescripcion.required' => 'La Descripción del Artículo es obligatoria.',
            'addArticuloPrecio.required' => 'El Costo es obligatorio.',
            'addArticuloFechaDesde.required' => 'La fecha "Válido Desde" es obligatoria.',
        ]);

        // 1. Crear el nuevo artículo
        Articulo::create([
            'cod_articulo' => $this->addArticuloCodigo,
            'descripcion' => $this->addArticuloDescripcion,
            'precio' => $this->addArticuloPrecio,
            'id_proveedor' => $this->proveedorId,
        ]);

        // 2. Guardar el costo en la tabla costo_articulos
        Costo_articulo::create([
            'cod_articulo' => $this->addArticuloCodigo,
            'desde' => $this->addArticuloFechaDesde,
            'costo' => $this->addArticuloPrecio,
        ]);

        session()->flash('message', '¡Artículo y su costo agregados exitosamente!');
        $this->closeAddArticuloModal();
        $this->refreshArticulos(); // Refrescar la lista de artículos
    }
}