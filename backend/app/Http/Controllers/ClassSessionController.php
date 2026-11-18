<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Horarios de clases para usuarios con sesión iniciada. */
class ClassSessionController extends Controller
{
    /** Horarios vigentes (que todavía no terminaron) con sus cupos libres. */
    public function index(Request $request): View
    {
        $classes = ClassSession::query()
            ->where('ends_at', '>', now())
            ->withCount('bookings')
            ->orderBy('starts_at')
            ->get();

        // class_session_id => id de la reserva del usuario actual.
        $myBookings = $request->user()->bookings()->pluck('id', 'class_session_id');

        return view('classes.index', [
            'classes' => $classes,
            'myBookings' => $myBookings,
            'disciplines' => $classes->pluck('discipline')->unique()->sort()->values(),
        ]);
    }
}
