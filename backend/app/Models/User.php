<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Usuario del sistema: administrador o alumno.
 * "role" es asignable, pero solo desde el CRUD de usuarios, que exige ser admin.
 * La contraseña y el token de "Recordarme" nunca se incluyen al serializar.
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_ALUMNO = 'alumno';

    /** Roles válidos con su nombre visible. */
    public const ROLES = [
        self::ROLE_ADMIN => 'Administrador',
        self::ROLE_ALUMNO => 'Alumno',
    ];

    /** Base del Gate "admin" (ver AppServiceProvider). */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Nombre visible del rol ("Administrador" o "Alumno"). */
    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * "hashed" aplica bcrypt automáticamente al asignar la contraseña.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
