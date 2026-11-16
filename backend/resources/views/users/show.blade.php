@extends('layouts.app')

@section('title', $user->name)

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Usuarios</p>
            <h1 class="page-title">{{ $user->name }}</h1>
        </div>
        <div class="row">
            <a href="{{ route('users.index') }}" class="btn btn-outline">Volver</a>
            <a href="{{ route('users.edit', $user) }}" class="btn btn-dark">Editar</a>
            @unless ($user->is(auth()->user()))
                <form method="POST" action="{{ route('users.destroy', $user) }}"
                      data-confirm="¿Eliminar a {{ $user->name }}? También se eliminarán sus reservas.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Eliminar</button>
                </form>
            @endunless
        </div>
    </div>

    <div class="card">
        <dl class="card-body details">
            <div><dt>Correo</dt><dd>{{ $user->email }}</dd></div>
            <div><dt>Rol</dt><dd><span class="badge {{ $user->isAdmin() ? 'red' : 'blue' }}">{{ $user->roleLabel() }}</span></dd></div>
            <div><dt>Alta</dt><dd>{{ $user->created_at?->format('d/m/Y') }}</dd></div>
            <div><dt>Última modificación</dt><dd>{{ $user->updated_at?->format('d/m/Y H:i') }}</dd></div>
        </dl>
    </div>

    <h2 class="section-title">Reservas</h2>
    @if ($bookings->isEmpty())
        <div class="empty"><p>Este usuario no tiene reservas.</p></div>
    @else
        <div class="table-wrap" role="region" aria-label="Reservas de {{ $user->name }}" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Disciplina</th>
                        <th scope="col">Instructor</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Horario</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookings as $booking)
                        <tr>
                            <td>{{ $booking->classSession->discipline }}</td>
                            <td>{{ $booking->classSession->instructor }}</td>
                            <td>{{ ucfirst($booking->classSession->starts_at->translatedFormat('l d/m/Y')) }}</td>
                            <td>{{ $booking->classSession->starts_at->format('H:i') }} – {{ $booking->classSession->ends_at->format('H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
