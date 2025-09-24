<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Proveedor; // Make sure this is the correct model for your suppliers
use App\Models\Articulo;  // We need the Article model for article creation
use App\Models\Costo_articulo; // We need the CostoArticulo model for cost creation
use Livewire\WithPagination; // If you plan to use pagination in the future, it's good to have it

class Proveedores extends Component
{
    // Public properties for the Create/Edit modal
    public $showModal = false; // Controls the visibility of the Create/Edit modal
    public $rif = '';          // Field for the supplier's RIF
    public $nombre = '';       // Field for the supplier's Name
    public $correo = '';       // NEW: Field for the supplier's Email
    public $editingProveedorId = null; // Stores the ID of the supplier being edited (null if new)

    // Public properties for the Delete Confirmation modal
    public $showDeleteConfirmationModal = false; // Controls the visibility of the confirmation modal
    public $proveedorToDeleteId = null;          // Stores the ID of the supplier to be deleted

    // New public properties for the Add Article modal
    public $showArticuloModal = false; // Controls the visibility of the Add Article modal
    public $currentProveedorIdForArticulo = null; // Stores the ID of the supplier for the new article
    public $articuloCodigo = '';        // Field for the article's code
    public $articuloDescripcion = '';   // Field for the article's description
    public $articuloPrecio = '';        // Field for the article's price (cost)
    public $articuloFechaDesde = '';    // Field for the cost start date

    // Properties for the "Assign Stores" modal
    public bool $showTiendaAssignmentModal = false;
    public ?Proveedor $assigningTiendasProveedor = null;
    public array $allTiendas = [];
    public array $assignedTiendas = [];

    // --- PROPIEDADES PARA EL MODAL DE DESCUENTO ---
    public bool $showDescuentoModal = false;
    public ?Proveedor $editingDescuentoProveedor = null;
    public $descuentoValue = 0;

    // Propiedad para el filtro de búsqueda
    public string $search = '';

    /**
     * Validation rules for the form fields.
     * Dynamically adjusted for the 'unique' rule in case of editing.
     *
     * @return array
     */
    protected function rules()
    {
        $rules = [
            'rif' => [
                'required',
                'string',
                'max:20',
                // The unique rule is adjusted to ignore the current supplier's RIF if we are editing
                $this->editingProveedorId
                    ? 'unique:proveedores,rif,' . $this->editingProveedorId
                    : 'unique:proveedores,rif',
            ],
            'nombre' => 'required|string|max:255',
            // NEW: Validation for the email field
            'correo' => [
                'required', // Ahora es obligatorio
                'email',
                'max:255',
                // Unique rule for email, ignoring the current supplier's email if editing
                $this->editingProveedorId
                    ? 'unique:proveedores,correo,' . $this->editingProveedorId
                    : 'unique:proveedores,correo',
            ],
        ];

        // Add rules for article fields only when the article modal is active
        if ($this->showArticuloModal) {
            $rules['articuloCodigo'] = [
                'required',
                'string',
                'max:50',
                'min:5',
                'unique:articulos,cod_articulo', // Validate uniqueness in the 'articulos' table
            ];
            $rules['articuloDescripcion'] = 'required|string|max:500';
            $rules['articuloPrecio'] = 'required|numeric|min:0';
            $rules['articuloFechaDesde'] = 'required|date';
        }

        return $rules;
    }

    /**
     * Custom validation messages.
     *
     * @var array
     */
    protected $messages = [
        'rif.required' => 'El campo RIF es obligatorio.',
        'rif.string' => 'El RIF debe ser una cadena de texto.',
        'rif.max' => 'El RIF no debe exceder los :max caracteres.',
        'rif.unique' => 'Ya existe un proveedor con este RIF.',
        'nombre.required' => 'El campo Nombre es obligatorio.',
        'nombre.string' => 'El Nombre debe ser una cadena de texto.',
        'nombre.max' => 'El Nombre no debe exceder los :max caracteres.',
        // NEW: Validation messages for email
        'correo.email' => 'El Correo Electrónico debe ser una dirección de correo válida.',
        'correo.max' => 'El Correo Electrónico no debe exceder los :max caracteres.',
        'correo.unique' => 'Este Correo Electrónico ya está en uso por otro proveedor.',

        // New messages for article fields
        'articuloCodigo.required' => 'El campo Código de Artículo es obligatorio.',
        'articuloCodigo.string' => 'El Código de Artículo debe ser una cadena de texto.',
        'articuloCodigo.max' => 'El Código de Artículo no debe exceder los :max caracteres.',
        'articuloCodigo.unique' => 'Ya existe un artículo con este código.',
        'articuloCodigo.min' => 'El Código de Artículo debe tener al menos :min caracteres.',
        'articuloDescripcion.required' => 'El campo Descripción del Artículo es obligatorio.',
        'articuloDescripcion.string' => 'La Descripción del Artículo debe ser una cadena de texto.',
        'articuloDescripcion.max' => 'La Descripción del Artículo no debe exceder los :max caracteres.',
        'articuloPrecio.required' => 'El campo Precio del Artículo es obligatorio.',
        'articuloPrecio.numeric' => 'El Precio del Artículo debe ser un número.',
        'articuloPrecio.min' => 'El Precio del Artículo debe ser al menos :min.',
        'articuloFechaDesde.required' => 'El campo "Fecha Desde" es obligatorio.',
        'articuloFechaDesde.date' => 'El campo "Fecha Desde" debe ser una fecha válida.',
    ];

    /**
     * Renders the component's view.
     *
     * @return \Illuminate\View\View
     */
    public function render()
    {
        // Iniciar la consulta para los proveedores
        $query = Proveedor::query();

        // Aplicar el filtro de búsqueda si hay un término de búsqueda
        if (trim($this->search)) {
            $searchTerm = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('proveedor', 'like', $searchTerm)
                  ->orWhere('rif', 'like', $searchTerm)
                  ->orWhere('correo', 'like', $searchTerm);
            });
        }

        $proveedores = $query->get();
        return view('livewire.proveedores', ['proveedores' => $proveedores]);
    }

    /**
     * Opens the modal to create a new supplier or edit an existing one.
     *
     * @param int|null $id The ID of the supplier to edit. If null, a new one is created.
     */
    public function openModal($id = null)
    {
        // Clear fields, including the new 'correo' field
        $this->reset(['rif', 'nombre', 'correo']);
        $this->resetValidation(); // Clear any previous validation errors

        if ($id) {
            // If an ID is provided, we are in edit mode
            $proveedor = Proveedor::find($id);
            if ($proveedor) {
                $this->editingProveedorId = $proveedor->id;
                $this->rif = $proveedor->rif;
                $this->nombre = $proveedor->proveedor; // Assumes the field in your DB is 'proveedor'
                $this->correo = $proveedor->correo; // NEW: Populate the email field
            } else {
                // If the supplier is not found, reset and open for new creation
                $this->editingProveedorId = null;
                session()->flash('message', 'Proveedor no encontrado.');
            }
        } else {
            // If no ID is provided, we are in creation mode
            $this->editingProveedorId = null;
        }

        $this->showModal = true; // Show the modal
    }

    /**
     * Closes the "New/Edit Supplier" modal.
     * Resets form fields and editing ID when closing the modal.
     */
    public function closeModal()
    {
        $this->showModal = false;
        // Clear fields, including 'correo'
        $this->reset(['rif', 'nombre', 'correo', 'editingProveedorId']);
        $this->resetValidation(); // Clear any validation errors
    }

    /**
     * Saves a new supplier or updates an existing one in the database.
     */
    public function saveProveedor()
    {
        // Validate form data using dynamic rules
        $this->validate();

        try {
            if ($this->editingProveedorId) {
                // If there is an editing ID, update the existing supplier
                $proveedor = Proveedor::find($this->editingProveedorId);
                if ($proveedor) {
                    $proveedor->update([
                        'rif' => $this->rif,
                        'proveedor' => $this->nombre,
                        'correo' => $this->correo, // NEW: Save the email
                    ]);
                    session()->flash('message', '¡Proveedor actualizado exitosamente!');
                } else {
                    session()->flash('message', 'Error: Proveedor no encontrado para actualizar.');
                }
            } else {
                // If there is no editing ID, create a new supplier
                Proveedor::create([
                    'rif' => $this->rif,
                    'proveedor' => $this->nombre,
                    'correo' => $this->correo, // NEW: Save the email
                ]);
                session()->flash('message', '¡Proveedor agregado exitosamente!');
            }

            // Close the modal
            $this->closeModal();

            // Livewire will automatically refresh the table when properties change.
            // If you need a forced refresh in complex cases, you can use:
            // $this->dispatch('$refresh');

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Validation errors are automatically handled by Livewire
            // and displayed in the view. We don't need a flash message here.
            // You can log if you wish: \Log::error($e->getMessage());
        } catch (\Exception $e) {
            // Handle other unexpected errors
            session()->flash('message', 'Error al procesar el proveedor: ' . $e->getMessage());
            // You can add a log here: \Log::error($e->getMessage());
        }
    }

    /**
     * Opens the confirmation modal to delete a supplier.
     *
     * @param int $id The ID of the supplier to delete.
     */
    public function confirmDelete($id)
    {
        $this->proveedorToDeleteId = $id;
        $this->showDeleteConfirmationModal = true;
    }

    /**
     * Closes the delete confirmation modal.
     */
    public function cancelDelete()
    {
        $this->proveedorToDeleteId = null;
        $this->showDeleteConfirmationModal = false;
    }

    /**
     * Deletes the supplier and all its associated articles.
     */
    public function deleteProveedor()
    {
        if (is_null($this->proveedorToDeleteId)) {
            session()->flash('message', 'Error: No se ha seleccionado ningún proveedor para eliminar.');
            return;
        }

        try {
            $proveedor = Proveedor::find($this->proveedorToDeleteId);

            if ($proveedor) {
                // Delete all articles associated with this supplier
                // Make sure the 'articulos' relationship is correctly defined in your Proveedor model
                // and that the Articulo model exists.
                // For example, in the Proveedor.php model, you should have something like:
                // public function articulos()
                // {
                //     return $this->hasMany(Articulo::class, 'proveedor_id'); // Make sure 'proveedor_id' is the correct foreign key
                // }
                $proveedor->articulos()->delete();

                // Then, delete the supplier
                $proveedor->delete();

                session()->flash('message', '¡Proveedor y sus artículos asociados eliminados exitosamente!');
            } else {
                session()->flash('message', 'Error: Proveedor no encontrado para eliminar.');
            }
        } catch (\Exception $e) {
            session()->flash('message', 'Error al eliminar proveedor: ' . $e->getMessage());
            // You can add a log here: \Log::error($e->getMessage());
        } finally {
            // Always close the confirmation modal and reset the ID
            $this->cancelDelete();
        }
    }

    /**
     * Opens the modal to add a new article for a specific supplier.
     *
     * @param int $proveedorId The ID of the supplier to associate the article with.
     */
    public function openArticuloModal($proveedorId)
    {
        $this->reset([
            'articuloCodigo',
            'articuloDescripcion',
            'articuloPrecio',
            'articuloFechaDesde'
        ]); // Clear article form fields
        $this->resetValidation(); // Clear any previous validation errors for article fields

        $this->currentProveedorIdForArticulo = $proveedorId;
        $this->showArticuloModal = true; // Show the article modal
    }

    /**
     * Closes the "Add Article" modal.
     * Resets article form fields and associated supplier ID.
     */
    public function closeArticuloModal()
    {
        $this->showArticuloModal = false;
        $this->reset([
            'articuloCodigo',
            'articuloDescripcion',
            'articuloPrecio',
            'articuloFechaDesde',
            'currentProveedorIdForArticulo'
        ]); // Clear all article-related properties
        $this->resetValidation(); // Clear any validation errors
    }

    /**
     * Saves a new article and its cost to the database.
     */
    public function saveArticulo()
    {
        // Validate the article form data
        $this->validate([
            'articuloCodigo' => 'required|string|min:5|max:50|unique:articulos,cod_articulo',
            'articuloDescripcion' => 'required|string|max:500',
            'articuloPrecio' => 'required|numeric|min:0',
            'articuloFechaDesde' => 'required|date',
        ]);

        try {
            // 1. Create the new article
            $articulo = Articulo::create([
                'cod_articulo' => $this->articuloCodigo,
                'descripcion' => $this->articuloDescripcion,
                'precio' => $this->articuloPrecio, // This will be the initial price
                'id_proveedor' => $this->currentProveedorIdForArticulo, // Changed from 'proveedor_id' to 'id_proveedor'
            ]);

            // 2. Save the cost in the osto_articulos table
            Costo_articulo::create([
                'cod_articulo' => $this->articuloCodigo,
                'desde' => $this->articuloFechaDesde,
                'costo' => $this->articuloPrecio,
            ]);

            session()->flash('message', '¡Artículo y su costo agregados exitosamente!');
            $this->closeArticuloModal(); // Close the modal on success

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Livewire will handle validation errors automatically
            // You can log if you wish: \Log::error($e->getMessage());
        } catch (\Exception $e) {
            session()->flash('message', 'Error al agregar artículo: ' . $e->getMessage());
            // You can add a log here: \Log::error($e->getMessage());
        }
    }

    /**
     * Abre el modal para asignar tiendas a un proveedor.
     *
     * @param int $proveedorId
     */
    public function openGestionarTiendasModal(int $proveedorId)
    {
        $this->assigningTiendasProveedor = Proveedor::find($proveedorId);

        if ($this->assigningTiendasProveedor) {
            // Obtener todas las tiendas únicas de la tabla de ventas como base
            $this->allTiendas = \App\Models\Venta::distinct()->orderBy('tienda')->pluck('tienda')->toArray();

            // Obtener las tiendas ya asignadas a este proveedor
            $this->assignedTiendas = $this->assigningTiendasProveedor->tiendaAssignments()->pluck('tienda_nombre')->toArray();

            $this->showTiendaAssignmentModal = true;
        }
    }

    /**
     * Cierra el modal de asignación de tiendas.
     */   
    public function closeGestionarTiendasModal()
    {
        $this->showTiendaAssignmentModal = false;
        $this->reset(['assigningTiendasProveedor', 'allTiendas', 'assignedTiendas']);
    }

    /**
     * Guarda las asignaciones de tiendas para el proveedor.
     */
    public function saveTiendaAssignments()
    {
        if (!$this->assigningTiendasProveedor) {
            return;
        }

        // Obtener las tiendas que estaban asignadas antes
        $currentAssignments = $this->assigningTiendasProveedor->tiendaAssignments()->pluck('tienda_nombre')->toArray();

        // Tiendas a añadir: las que están en $this->assignedTiendas pero no en $currentAssignments
        $toAdd = array_diff($this->assignedTiendas, $currentAssignments);
        foreach ($toAdd as $tienda) {
            $this->assigningTiendasProveedor->tiendaAssignments()->create(['tienda_nombre' => $tienda]);
        }

        // Tiendas a eliminar: las que están en $currentAssignments pero no en $this->assignedTiendas
        $toRemove = array_diff($currentAssignments, $this->assignedTiendas);
        if (!empty($toRemove)) {
            $this->assigningTiendasProveedor->tiendaAssignments()->whereIn('tienda_nombre', $toRemove)->delete();
        }

        session()->flash('message', '¡Asignación de tiendas actualizada exitosamente!');
        $this->closeGestionarTiendasModal();
    }

    // --- MÉTODOS PARA EL MODAL DE DESCUENTO ---

    public function openDescuentoModal(int $proveedorId)
    {
        $this->editingDescuentoProveedor = Proveedor::find($proveedorId);
        if ($this->editingDescuentoProveedor) {
            $this->descuentoValue = $this->editingDescuentoProveedor->descuento ?? 0;
            $this->resetValidation();
            $this->showDescuentoModal = true;
        }
    }

    public function closeDescuentoModal()
    {
        $this->showDescuentoModal = false;
        $this->editingDescuentoProveedor = null;
        $this->descuentoValue = 0;
    }

    public function saveDescuento()
    {
        if (!$this->editingDescuentoProveedor) {
            return;
        }

        $this->validate([
            'descuentoValue' => 'required|numeric|min:0|max:100',
        ]);

        $this->editingDescuentoProveedor->descuento = $this->descuentoValue;
        $this->editingDescuentoProveedor->save();

        session()->flash('message', 'Descuento actualizado correctamente para ' . $this->editingDescuentoProveedor->proveedor);

        $this->closeDescuentoModal();
    }
}
