<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reglas y mensajes comunes para crear y editar usuarios.
 * StoreUserRequest y UpdateUserRequest solo cambian la regla de la contraseña
 * y el correo único.
 */
abstract class UserRequest extends FormRequest
{
    /** Segunda barrera además del middleware "can:admin" de las rutas. */
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /** Normaliza antes de validar: sin espacios sobrantes y correo en minúsculas. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * Reglas iguales en alta y edición. El rol solo puede ser uno de User::ROLES.
     *
     * @return array<string, mixed>
     */
    protected function commonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ];
    }

    /**
     * Contraseña: mínimo 8 caracteres, con al menos una letra y un número.
     *
     * @return array<int, string>
     */
    protected function passwordRules(): array
    {
        return ['string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'];
    }

    /**
     * Mensajes de error en español.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max' => 'El campo :attribute no puede superar :max caracteres.',
            'email.email' => 'Ingresá un correo válido.',
            'email.unique' => 'Ya existe un usuario con ese correo.',
            'role.in' => 'Seleccioná un rol válido.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'password.regex' => 'La contraseña debe incluir al menos una letra y un número.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }

    /**
     * Nombres visibles de los campos para reemplazar :attribute en los mensajes.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo',
            'role' => 'rol',
            'password' => 'contraseña',
        ];
    }
}
