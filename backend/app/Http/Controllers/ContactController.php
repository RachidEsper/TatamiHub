<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Formulario de contacto público de la landing.
 * La ruta tiene un límite de 5 envíos por minuto para frenar el spam.
 */
class ContactController extends Controller
{
    /**
     * Valida y guarda un mensaje de contacto. Siempre vuelve a la sección
     * #contacto de la landing para que se vean los errores o la confirmación.
     */
    public function store(Request $request): RedirectResponse
    {
        $back = rtrim(route('home'), '/').'/#contacto';

        $validator = Validator::make([
            'name' => trim((string) $request->input('name')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => trim((string) $request->input('phone')) ?: null,
            'reason' => (string) $request->input('reason'),
            'message' => trim((string) $request->input('message')),
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            // Opcional: dígitos, espacios, +, -, paréntesis (ej. +54 11 5555-0142).
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s()\-]{6,}$/'],
            'reason' => ['required', Rule::in(array_keys(ContactMessage::REASONS))],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'phone.max' => 'El teléfono no puede superar :max caracteres.',
            'phone.regex' => 'Ingresá un teléfono válido (solo números, espacios, +, - o paréntesis).',
            'reason.required' => 'Seleccioná el motivo de tu consulta.',
            'reason.in' => 'Seleccioná un motivo válido.',
            'name.required' => 'Ingresá tu nombre.',
            'name.max' => 'El nombre no puede superar :max caracteres.',
            'email.required' => 'Ingresá tu correo.',
            'email.email' => 'Ingresá un correo válido.',
            'email.max' => 'El correo no puede superar :max caracteres.',
            'message.required' => 'Escribí tu mensaje.',
            'message.min' => 'El mensaje debe tener al menos :min caracteres.',
            'message.max' => 'El mensaje no puede superar :max caracteres.',
        ]);

        if ($validator->fails()) {
            return redirect($back)->withErrors($validator, 'contact')->withInput();
        }

        ContactMessage::create($validator->validated());

        return redirect($back)->with('contact_status', '¡Gracias! Recibimos tu mensaje y te responderemos pronto.');
    }
}
