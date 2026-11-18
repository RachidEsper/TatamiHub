<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Bandeja de mensajes de contacto. Las rutas exigen el permiso "admin". */
class ContactMessageController extends Controller
{
    /** Lista paginada de mensajes: primero los no leídos y, dentro de cada grupo, los más nuevos. */
    public function index(): View
    {
        $messages = ContactMessage::query()
            ->orderByRaw('read_at is not null') // primero los no leídos
            ->latest()
            ->paginate(15);

        return view('messages.index', ['messages' => $messages]);
    }

    /** Muestra el mensaje y lo marca como leído. */
    public function show(ContactMessage $message): View
    {
        $message->markAsRead();

        return view('messages.show', ['message' => $message]);
    }

    /** Elimina el mensaje definitivamente. */
    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('messages.index')->with('status', 'Mensaje eliminado.');
    }
}
