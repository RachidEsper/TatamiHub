<?php

namespace App\Models;

use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Una clase con fecha, horario y cupo máximo.
 *
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 */
#[Fillable(['discipline', 'instructor', 'starts_at', 'ends_at', 'capacity'])]
class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    /** Horas de anticipación mínimas para cancelar una reserva. */
    public const CANCEL_LIMIT_HOURS = 2;

    /**
     * Convierte las fechas a Carbon y el cupo a entero al leerlos.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Si ya pasó la hora de inicio. Una clase iniciada no admite reservas. */
    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }

    /** Momento a partir del cual ya no se puede cancelar una reserva. */
    public function cancellationDeadline(): Carbon
    {
        return $this->starts_at->copy()->subHours(self::CANCEL_LIMIT_HOURS);
    }

    /** Si todavía se está antes del límite de cancelación (CANCEL_LIMIT_HOURS antes del inicio). */
    public function canBeCancelled(): bool
    {
        return now()->lt($this->cancellationDeadline());
    }

    /** Cupos libres. Usa bookings_count si la consulta lo cargó con withCount(). */
    public function availableSpots(): int
    {
        $booked = $this->bookings_count ?? $this->bookings()->count();

        return max(0, $this->capacity - $booked);
    }
}
