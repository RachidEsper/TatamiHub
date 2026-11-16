<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use Illuminate\View\View;

/** Página pública de inicio, con una vista previa de las próximas clases. */
class LandingController extends Controller
{
    public function __invoke(): View
    {
        $nextClasses = ClassSession::query()
            ->where('starts_at', '>', now())
            ->withCount('bookings')
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        return view('landing', ['nextClasses' => $nextClasses]);
    }
}
