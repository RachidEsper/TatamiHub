<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ClassSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Reservas del alumno: listar, reservar y cancelar. Requiere sesión iniciada. */
class BookingController extends Controller
{
    /** Reservas del usuario actual, ordenadas por fecha de la clase. */
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->select('bookings.*')
            ->join('class_sessions', 'class_sessions.id', '=', 'bookings.class_session_id')
            ->orderBy('class_sessions.starts_at')
            ->with('classSession')
            ->get();

        return view('bookings.index', ['bookings' => $bookings]);
    }

    /**
     * Reserva una clase. Las reglas se validan dentro de una transacción que
     * bloquea la fila de la clase, para que dos reservas simultáneas no
     * superen el cupo.
     */
    public function store(Request $request, ClassSession $classSession): RedirectResponse
    {
        $user = $request->user();

        try {
            $error = DB::transaction(function () use ($user, $classSession): ?string {
                $class = ClassSession::query()->lockForUpdate()->findOrFail($classSession->id);

                if ($class->hasStarted()) {
                    return 'La clase ya comenzó y no admite reservas.';
                }

                if ($class->bookings()->where('user_id', $user->id)->exists()) {
                    return 'Ya tenés una reserva para esta clase.';
                }

                if ($class->bookings()->count() >= $class->capacity) {
                    return 'La clase no tiene cupos disponibles.';
                }

                $class->bookings()->create(['user_id' => $user->id]);

                return null;
            });
        } catch (UniqueConstraintViolationException) {
            // Respaldo: el índice único de la base de datos frena el duplicado.
            $error = 'Ya tenés una reserva para esta clase.';
        }

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('status', "Reserva confirmada: {$classSession->discipline}, "
            .$classSession->starts_at->translatedFormat('d/m H:i').' h.');
    }

    /**
     * Cancela (elimina) una reserva propia hasta 2 horas antes de la clase.
     * Si la reserva es de otro usuario responde 403, aunque sea administrador.
     */
    public function destroy(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        if (! $booking->classSession->canBeCancelled()) {
            return back()->with('error', 'Las reservas solo pueden cancelarse hasta '
                .ClassSession::CANCEL_LIMIT_HOURS.' horas antes del inicio de la clase.');
        }

        $booking->delete();

        return back()->with('status', 'Reserva cancelada. El cupo quedó libre.');
    }
}
