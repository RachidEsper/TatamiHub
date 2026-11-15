<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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
            'message' => trim((string) $request->input('message')),
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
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
