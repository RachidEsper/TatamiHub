<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CRUD de usuarios. Las rutas exigen el permiso "admin" (ver routes/web.php). */
class UserController extends Controller
{
    /** Lista paginada (10 por página) con la cantidad de reservas de cada usuario. */
    public function index(): View
    {
        $users = User::query()->withCount('bookings')->orderBy('name')->paginate(10);

        return view('users.index', ['users' => $users]);
    }

    /** Formulario de alta, con el rol "alumno" preseleccionado. */
    public function create(): View
    {
        return view('users.create', ['user' => new User(['role' => User::ROLE_ALUMNO])]);
    }

    /** Crea el usuario con los datos ya validados por StoreUserRequest. */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        // La contraseña se guarda hasheada por el cast "hashed" del modelo.
        $user = User::create($request->validated());

        return redirect()->route('users.show', $user)->with('status', 'Usuario creado correctamente.');
    }

    /** Detalle del usuario y sus reservas ordenadas por fecha de la clase. */
    public function show(User $user): View
    {
        $bookings = $user->bookings()
            ->select('bookings.*')
            ->join('class_sessions', 'class_sessions.id', '=', 'bookings.class_session_id')
            ->orderBy('class_sessions.starts_at')
            ->with('classSession')
            ->get();

        return view('users.show', ['user' => $user, 'bookings' => $bookings]);
    }

    /** Formulario de edición (el mismo parcial que el alta). */
    public function edit(User $user): View
    {
        return view('users.edit', ['user' => $user]);
    }

    /** Guarda los cambios. Si la contraseña viene vacía, se conserva la actual. */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Evita que el administrador se quite a sí mismo el acceso al CRUD.
        if ($user->is($request->user()) && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withInput()->with('error', 'No podés quitarte el rol de administrador.');
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.show', $user)->with('status', 'Usuario actualizado correctamente.');
    }

    /** Elimina al usuario. El administrador no puede eliminarse a sí mismo. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'No podés eliminar tu propio usuario.');
        }

        // Sus reservas se eliminan en cascada (clave foránea) y liberan los cupos.
        $user->delete();

        return redirect()->route('users.index')->with('status', 'Usuario eliminado correctamente.');
    }
}
