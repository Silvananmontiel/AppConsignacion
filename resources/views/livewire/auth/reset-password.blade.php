<div class="flex flex-col gap-6">
    <x-auth-header :title="__('Restablecer Contraseña')" :description="__('Introduce tu nueva contraseña a continuación')" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="resetPassword" class="flex flex-col gap-6">
        <!-- Email Address -->
        <flux:input
            wire:model="email"
            :label="__('Correo Electrónico')"
            type="email"
            required
            autofocus
            placeholder="email@ejemplo.com"
        />

        <!-- Password -->
        <flux:input
            wire:model="password"
            :label="__('Nueva Contraseña')"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="__('•••••••••••••')"
            viewable
        />

        <!-- Confirm Password -->
        <flux:input
            wire:model="password_confirmation"
            :label="__('Confirmar Contraseña')"
            type="password"
            required
            autocomplete="new-password"
            :placeholder="__('•••••••••••••')"
            viewable
        />

        <flux:button variant="primary" type="submit" class="w-full">{{ __('Restablecer Contraseña') }}</flux:button>
    </form>
</div>
