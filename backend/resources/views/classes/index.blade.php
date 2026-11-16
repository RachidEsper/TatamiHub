@extends('layouts.app')

@section('title', 'Clases')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Horarios</p>
            <h1 class="page-title">Clases disponibles</h1>
            <p>Reservá un lugar. Podés cancelar hasta {{ \App\Models\ClassSession::CANCEL_LIMIT_HOURS }} horas antes del inicio.</p>
        </div>
    </div>

    @if ($classes->isEmpty())
        <div class="empty">
            <p>No hay clases programadas por el momento.</p>
        </div>
    @else
        <div class="filter-bar">
            <div class="field">
                <label for="discipline-filter">Disciplina</label>
                <select id="discipline-filter" class="select" data-filter-target="#classes-table">
                    <option value="">Todas</option>
                    @foreach ($disciplines as $discipline)
                        <option value="{{ $discipline }}">{{ $discipline }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p id="filter-status" class="sr-only" role="status" aria-live="polite"></p>

        <div class="table-wrap" role="region" aria-label="Clases disponibles" tabindex="0">
            <table id="classes-table">
                <thead>
                    <tr>
                        <th scope="col">Disciplina</th>
                        <th scope="col">Instructor</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Horario</th>
                        <th scope="col">Cupos</th>
                        <th scope="col"><span class="sr-only">Acción</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($classes as $class)
                        @php
                            $available = $class->availableSpots();
                            $bookingId = $myBookings[$class->id] ?? null;
                            // Contexto para lectores de pantalla en los botones de la fila.
                            $context = $class->discipline.', '.$class->starts_at->translatedFormat('l d/m').' a las '.$class->starts_at->format('H:i');
                        @endphp
                        <tr data-discipline="{{ $class->discipline }}">
                            <td><strong>{{ $class->discipline }}</strong></td>
                            <td>{{ $class->instructor }}</td>
                            <td>{{ ucfirst($class->starts_at->translatedFormat('l d/m')) }}</td>
                            <td>{{ $class->starts_at->format('H:i') }} – {{ $class->ends_at->format('H:i') }}</td>
                            <td>
                                <span class="badge {{ $available === 0 ? 'red' : ($available <= 2 ? 'amber' : 'green') }}">
                                    {{ $available }} de {{ $class->capacity }}
                                </span>
                            </td>
                            <td class="actions">
                                @if ($bookingId)
                                    <span class="badge blue">Reservada</span>
                                    @if ($class->canBeCancelled())
                                        <form method="POST" action="{{ route('bookings.destroy', $bookingId) }}"
                                              data-confirm="¿Cancelar tu reserva de {{ $class->discipline }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-small">Cancelar<span class="sr-only"> reserva de {{ $context }}</span></button>
                                        </form>
                                    @endif
                                @elseif ($class->hasStarted())
                                    <span class="badge">En curso</span>
                                @elseif ($available === 0)
                                    <button type="button" class="btn btn-outline btn-small" disabled>Completa<span class="sr-only">: {{ $context }}</span></button>
                                @else
                                    <form method="POST" action="{{ route('bookings.store', $class) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-small">Reservar<span class="sr-only"> {{ $context }}</span></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="filter-empty hide">No hay clases de esa disciplina.</p>
        </div>
    @endif
@endsection
