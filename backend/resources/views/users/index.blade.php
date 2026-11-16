@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Administración</p>
            <h1 class="page-title">Usuarios</h1>
            <p>{{ $users->total() }} {{ $users->total() === 1 ? 'usuario registrado' : 'usuarios registrados' }}.</p>
        </div>
        <a href="{{ route('users.create') }}" class="btn btn-primary">Nuevo usuario</a>
    </div>

    <div class="table-wrap" role="region" aria-label="Usuarios" tabindex="0">
        <table>
            <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Correo</th>
                    <th scope="col">Rol</th>
                    <th scope="col">Reservas</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td><a class="text-link" href="{{ route('users.show', $user) }}">{{ $user->name }}</a></td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge {{ $user->isAdmin() ? 'red' : 'blue' }}">{{ $user->roleLabel() }}</span></td>
                        <td>{{ $user->bookings_count }}</td>
                        <td class="actions">
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-outline btn-small">Editar<span class="sr-only"> a {{ $user->name }}</span></a>
                            @unless ($user->is(auth()->user()))
                                <form method="POST" action="{{ route('users.destroy', $user) }}"
                                      data-confirm="¿Eliminar a {{ $user->name }}? También se eliminarán sus reservas.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-small">Eliminar<span class="sr-only"> a {{ $user->name }}</span></button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No hay usuarios.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <nav class="pager" aria-label="Paginación">
            @if ($users->onFirstPage())
                <span class="btn btn-outline btn-small" aria-disabled="true">Anterior</span>
            @else
                <a href="{{ $users->previousPageUrl() }}" class="btn btn-outline btn-small" rel="prev">Anterior</a>
            @endif
            <span class="muted">Página {{ $users->currentPage() }} de {{ $users->lastPage() }}</span>
            @if ($users->hasMorePages())
                <a href="{{ $users->nextPageUrl() }}" class="btn btn-outline btn-small" rel="next">Siguiente</a>
            @else
                <span class="btn btn-outline btn-small" aria-disabled="true">Siguiente</span>
            @endif
        </nav>
    @endif
@endsection
