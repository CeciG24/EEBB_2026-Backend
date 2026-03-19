<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'institucion',
        'nivel',
        'licenciatura',
        'semestre',
        'tipo_inscripcion',
        'rol',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    // ── Relaciones ─────────────────────────────────────────

    public function inscripcion()
    {
        return $this->hasOne(Inscripcion::class);
    }

    public function inscripcionesValidadas()
    {
        // Inscripciones que este admin ha validado
        return $this->hasMany(Inscripcion::class, 'validado_por');
    }

    public function trabajos()
    {
        return $this->hasMany(Trabajo::class, 'user_id');
    }

    public function trabajosRevisados()
    {
        return $this->hasMany(Trabajo::class, 'revisado_por');
    }

    // ── Helpers de rol ─────────────────────────────────────

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function esAlumno(): bool
    {
        return $this->rol === 'alumno';
    }
}
