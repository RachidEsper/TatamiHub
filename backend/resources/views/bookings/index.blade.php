@extends('layouts.app')

@section('title', 'Mis reservas')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Reservas</p>
            <h1 class="page-title">Mis reservas</h1>
            <p>Al cancelar una reserva se libera el cupo para otro alumno.</p>
        </div>
        <a href="{{ route('classes.index') }}" class="btn btn-outline">Ver clases</a>
    </div>

    @if ($bookings->isEmpty())
        <div class="empty">
            <p>Todavía no tenés reservas.</p>
            <a href="{{ route('classes.index') }}" class="btn btn-primary">Reservar una clase</a>
        </div>
    @else
        <div class="table-wrap" role="region" aria-label="Mis reservas" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Disciplina</th>
                        <th scope="col">Instructor</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Horario</th>
                        <th scope="col"><span class="sr-only">Acción</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookings as $booking)
                        @php($class = $booking->classSession)
                        <tr>
                            <td><strong>{{ $class->discipline }}</strong></td>
                            <td>{{ $class->instructor }}</td>
                            <td>{{ ucfirst($class->starts_at->translatedFormat('l d/m/Y')) }}</td>
                            <td>{{ $class->starts_at->format('H:i') }} – {{ $class->ends_at->format('H:i') }}</td>
                            <td class="actions">
                                @if ($class->canBeCancelled())
                                    <form method="POST" action="{{ route('bookings.destroy', $booking) }}"
                                          data-confirm="¿Cancelar tu reserva de {{ $class->discipline }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-small">Cancelar<span class="sr-only"> reserva de {{ $class->discipline }}, {{ $class->starts_at->translatedFormat('l d/m') }} a las {{ $class->starts_at->format('H:i') }}</span></button>
                                    </form>
                                @elseif ($class->ends_at->isPast())
                                    <span class="badge">Finalizada</span>
                                @else
                                    {{-- El motivo va como texto (no solo en title), así lo leen teclado, táctil y lectores de pantalla. --}}
                                    <span class="badge amber">No cancelable</span>
                                    <span class="sr-only">: solo se puede cancelar hasta {{ \App\Models\ClassSession::CANCEL_LIMIT_HOURS }} horas antes del inicio.</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
