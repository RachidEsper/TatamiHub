<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Mensaje recibido desde el formulario de contacto de la landing. */
#[Fillable(['name', 'email', 'phone', 'reason', 'message'])]
class ContactMessage extends Model
{
    /** Motivos válidos del formulario con su nombre visible. */
    public const REASONS = [
        'consulta' => 'Consulta general',
        'clase_prueba' => 'Clase de prueba',
        'horarios' => 'Horarios',
        'precios' => 'Precios',
        'otro' => 'Otro',
    ];

    /** Nombre visible del motivo (ej. "clase_prueba" → "Clase de prueba"). */
    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /** Un mensaje está leído si tiene fecha de lectura. */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * Guarda la fecha de lectura la primera vez que se abre.
     * Usa forceFill porque read_at no es asignable desde el formulario.
     */
    public function markAsRead(): void
    {
        if (! $this->isRead()) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    /**
     * Filtro para consultas: ContactMessage::query()->unread().
     *
     * @param  Builder<ContactMessage>  $query
     */
    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }
}
