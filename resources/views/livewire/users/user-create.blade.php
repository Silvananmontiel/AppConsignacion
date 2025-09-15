<main>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            {{ __('Crear Nuevo Usuario') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                <div class="p-6 md:p-8">

                    <x-auth-session-status class="mb-4" :status="session('message')" />

                    <form wire:submit="saveUser" class="flex flex-col gap-6">
                        <!-- Name -->
                        <flux:input
                            wire:model.defer="name"
                            :label="__('Nombre')"
                            type="text"
                            required
                            autofocus
                            autocomplete="name"
                            :placeholder="__('Nombre completo')"
                        />

                        <!-- Email Address -->
                        <flux:input
                            wire:model.defer="email"
                            :label="__('Correo Electrónico')"
                            type="email"
                            required
                            autocomplete="email"
                            placeholder="email@ejemplo.com"
                        />

                        <!-- Role -->
                        
                        <x-select
                            label="Seleccionar Rol"
                            placeholder="Seleccione un rol para el usuario"
                            :options="$roles"
                            wire:model.defer="role"
                            option-label="name"
                            option-value="id"
                            required
                            color="slate"
                            
                        />

                        <!-- Password -->
                        <flux:input
                            wire:model.defer="password"
                            :label="__('Contraseña')"
                            type="password"
                            required
                            autocomplete="new-password"
                            :placeholder="__('Contraseña')"
                            viewable
                        />

                        <!-- Confirm Password -->
                        <flux:input
                            wire:model.defer="password_confirmation"
                            :label="__('Confirmar contraseña')"
                            type="password"
                            required
                            autocomplete="new-password"
                            :placeholder="__('Confirmar contraseña')"
                            viewable
                        />

                        <div class="flex items-center justify-end pt-4">
                            <flux:button type="submit" variant="primary" class="w-full md:w-auto">
                                {{ __('Crear Usuario') }}
                            </flux:button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
