@extends('layouts.app')

@section('title', 'Mensaje de '.$message->name)

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Mensajes</p>
            <h1 class="page-title">Mensaje de {{ $message->name }}</h1>
        </div>
        <div class="row">
            <a href="{{ route('messages.index') }}" class="btn btn-outline">Volver</a>
            <a href="mailto:{{ rawurlencode($message->email) }}?subject={{ rawurlencode('Respuesta de Academia Norte: '.$message->reasonLabel()) }}" class="btn btn-dark">Responder por correo</a>
            <form method="POST" action="{{ route('messages.destroy', $message) }}"
                  data-confirm="¿Eliminar el mensaje de {{ $message->name }}?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Eliminar</button>
            </form>
        </div>
    </div>

    <div class="card">
        <dl class="card-body details">
            <div><dt>Nombre</dt><dd>{{ $message->name }}</dd></div>
            <div><dt>Correo</dt><dd>{{ $message->email }}</dd></div>
            <div>
                <dt>Teléfono</dt>
                <dd>
                    @if ($message->phone)
                        <a class="text-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $message->phone) }}">{{ $message->phone }}</a>
                    @else
                        <span class="muted">No indicado</span>
                    @endif
                </dd>
            </div>
            <div><dt>Motivo</dt><dd><span class="badge blue">{{ $message->reasonLabel() }}</span></dd></div>
            <div><dt>Recibido</dt><dd>{{ $message->created_at->format('d/m/Y H:i') }}</dd></div>
            <div><dt>Leído</dt><dd>{{ $message->read_at?->format('d/m/Y H:i') }}</dd></div>
        </dl>
    </div>

    <h2 class="section-title">Mensaje</h2>
    <div class="card">
        <div class="card-body message-body">{{ $message->message }}</div>
    </div>
@endsection
