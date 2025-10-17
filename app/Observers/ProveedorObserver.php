<?php

namespace App\Observers;

use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProveedorObserver
{
    /**
     * Handle the Proveedor "created" event.
     *
     * @param  \App\Models\Proveedor  $proveedor
     * @return void
     */
    public function created(Proveedor $proveedor): void
    {
        // Usar el correo del proveedor si existe y es válido.
        // Si no, generar uno a partir del RIF como respaldo.
        if (!empty($proveedor->correo) && filter_var($proveedor->correo, FILTER_VALIDATE_EMAIL)) {
            $email = $proveedor->correo;
        } else {
            // ¡Asegúrate de cambiar 'tu-dominio.com' por tu dominio real!
            $email = strtolower(str_replace(['-', ' '], '', $proveedor->rif)) . '@tu-dominio.com';
            Log::warning("Proveedor '{$proveedor->proveedor}' (ID: {$proveedor->id}) no tiene un correo válido. Se generó uno temporal: {$email}");
        }

        // Generar una contraseña aleatoria y segura.
        // Se recomienda generar una contraseña más robusta y enviarla por correo electrónico al proveedor.
        $password = 'password'; // Considera usar Str::random(10) o similar para mayor seguridad.

        try {
            // Crear el nuevo usuario
            $user = User::create([
                'name' => $proveedor->proveedor,
                'email' => $email,
                'password' => Hash::make($password),
                'proveedor_id' => $proveedor->id,
            ]);

            // Asignar el rol 'proveedor'
            $user->assignRole('proveedor');

            // Opcional pero recomendado: Guardar la contraseña en los logs para que el administrador
            // pueda comunicarla al proveedor por primera vez.
            Log::info("Usuario creado para el proveedor: {$proveedor->proveedor} (ID: {$proveedor->id}). " .
                      "Email: {$email}, Contraseña Temporal: {$password}");
        } catch (\Illuminate\Database\QueryException $e) {
            // Código de error para 'duplicate entry' en MySQL es 1062.
            if ($e->errorInfo[1] == 1062) {
                Log::error("No se pudo crear el usuario para el proveedor '{$proveedor->proveedor}' (ID: {$proveedor->id}). El email '{$email}' ya existe en el sistema.");
            } else {
                Log::error("Error de base de datos al crear usuario para el proveedor '{$proveedor->proveedor}': " . $e->getMessage());
            }
        } catch (\Throwable $e) {
            Log::error("Error inesperado al crear usuario para el proveedor '{$proveedor->proveedor}': " . $e->getMessage());
        }
    }

    /**
     * Handle the Proveedor "updated" event.
     *
     * @param  \App\Models\Proveedor  $proveedor
     * @return void
     */
    public function updated(Proveedor $proveedor): void
    {
        // Obtener el usuario asociado. Asume que la relación se llama 'user'.
        // Asegúrate de que tienes una relación 'user' en tu modelo Proveedor:
        // public function user() { return $this->hasOne(User::class, 'proveedor_id'); }
        $user = $proveedor->user;

        if ($user) {
            // Actualizar el nombre del usuario si el nombre del proveedor cambió.
            if ($proveedor->isDirty('proveedor')) {
                $user->update(['name' => $proveedor->proveedor]);
            }

            // Actualizar el email del usuario si el correo del proveedor cambió.
            if ($proveedor->isDirty('correo') && !empty($proveedor->correo) && filter_var($proveedor->correo, FILTER_VALIDATE_EMAIL)) {
                // Verificar que el nuevo email no esté en uso por otro usuario.
                if (!User::where('email', $proveedor->correo)->where('id', '!=', $user->id)->exists()) {
                    $user->update(['email' => $proveedor->correo]);
                    Log::info("Email del usuario para el proveedor '{$proveedor->proveedor}' (ID: {$proveedor->id}) actualizado a: {$proveedor->correo}");
                } else {
                    Log::warning("No se pudo actualizar el email del usuario para el proveedor '{$proveedor->proveedor}'. El email '{$proveedor->correo}' ya está en uso.");
                }
            }
        }
    }
}
