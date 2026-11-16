@extends('layouts.app')

@section('title', 'Mensajes')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Administración</p>
            <h1 class="page-title">Mensajes de contacto</h1>
            <p>Consultas enviadas desde el formulario de la página de inicio.</p>
        </div>
    </div>

    @if ($messages->isEmpty())
        <div class="empty">
            <p>Todavía no llegó ningún mensaje.</p>
        </div>
    @else
        <div class="table-wrap" role="region" aria-label="Mensajes de contacto" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Estado</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Motivo</th>
                        <th scope="col">Mensaje</th>
                        <th scope="col">Recibido</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($messages as $message)
                        <tr @class(['unread' => ! $message->isRead()])>
                            <td>
                                @if ($message->isRead())
                                    <span class="badge">Leído</span>
                                @else
                                    <span class="badge red">Nuevo</span>
                                @endif
                            </td>
                            <td><a class="text-link" href="{{ route('messages.show', $message) }}">{{ $message->name }}</a></td>
                            <td>{{ $message->email }}</td>
                            <td><span class="badge blue">{{ $message->reasonLabel() }}</span></td>
                            <td class="excerpt">{{ \Illuminate\Support\Str::limit($message->message, 60) }}</td>
                            <td>{{ $message->created_at->format('d/m/Y H:i') }}</td>
                            <td class="actions">
                                <a href="{{ route('messages.show', $message) }}" class="btn btn-outline btn-small">Ver<span class="sr-only"> mensaje de {{ $message->name }}</span></a>
                                <form method="POST" action="{{ route('messages.destroy', $message) }}"
                                      data-confirm="¿Eliminar el mensaje de {{ $message->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-small">Eliminar<span class="sr-only"> mensaje de {{ $message->name }}</span></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($messages->hasPages())
            <nav class="pager" aria-label="Paginación">
                @if ($messages->onFirstPage())
                    <span class="btn btn-outline btn-small" aria-disabled="true">Anterior</span>
                @else
                    <a href="{{ $messages->previousPageUrl() }}" class="btn btn-outline btn-small" rel="prev">Anterior</a>
                @endif
                <span class="muted">Página {{ $messages->currentPage() }} de {{ $messages->lastPage() }}</span>
                @if ($messages->hasMorePages())
                    <a href="{{ $messages->nextPageUrl() }}" class="btn btn-outline btn-small" rel="next">Siguiente</a>
                @else
                    <span class="btn btn-outline btn-small" aria-disabled="true">Siguiente</span>
                @endif
            </nav>
        @endif
    @endif
@endsection
