<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.auth.split')]
#[Title('Restablecer Contraseña')]
class ForgotPassword extends Component
{
    public string $email = '';
    public ?string $status = null;

    public function sendPasswordResetLink()
    {
        $this->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(['email' => $this->email]);

        if ($status === Password::RESET_LINK_SENT) {
            // Usamos session()->flash() para que el mensaje aparezca después de la redirección o recarga.
            session()->flash('status', __($status));
            // Limpiamos el campo de email después de un envío exitoso.
            $this->email = '';
            return;
        }

        $this->addError('email', __($status));
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}
