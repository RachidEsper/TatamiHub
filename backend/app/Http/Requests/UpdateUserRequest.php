<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/** Validación de la edición de usuario: la contraseña es opcional. */
class UpdateUserRequest extends UserRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            // El correo debe ser único, sin contar al propio usuario que se edita.
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            // Si se deja vacía, se conserva la contraseña actual.
            'password' => ['nullable', ...$this->passwordRules()],
        ];
    }
}
