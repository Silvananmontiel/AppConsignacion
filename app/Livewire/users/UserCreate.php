<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app')]
class UserCreate extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $role = '';

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            // Validamos que el rol exista en nuestra tabla de roles
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
        ];
    }

    public function saveUser(): void
    {
        $validated = $this->validate();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->assignRole($validated['role']);

        session()->flash('message', 'Usuario creado exitosamente.');

        // Reseteamos el formulario para poder crear otro usuario si se desea
        $this->reset(['name', 'email', 'password', 'password_confirmation', 'role']);
    }

    public function render()
    {
        // Obtenemos todos los roles para mostrarlos en un selector
        $roles = Role::all()->map(function ($role) {
            return ['id' => $role->name, 'name' => ucfirst($role->name)];
        })->toArray();

        return view('livewire.users.user-create', [
            'roles' => $roles
        ]);
    }
}
