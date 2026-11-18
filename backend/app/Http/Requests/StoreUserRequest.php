<?php

namespace App\Http\Requests;

/** Validación del alta de usuario: correo único y contraseña obligatoria. */
class StoreUserRequest extends UserRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', ...$this->passwordRules()],
        ];
    }
}
