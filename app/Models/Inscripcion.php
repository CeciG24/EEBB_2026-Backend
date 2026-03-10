<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';

    protected $fillable = [
        'user_id',
        'tipo',
        'nivel',
        'monto',
        'estado',
        'ruta_comprobante',
        'fecha_confirmacion',
        'validado_por',
    ];

    protected $appends = [
        'comprobante_url',
        'tipo_label',
        'estado_badge',
    ];

    protected $casts = [
        'fecha_confirmacion' => 'datetime',
        'monto'              => 'float',
    ];

    // ── Relaciones ─────────────────────────────────────────

    public function alumno()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function validador()
    {
        return $this->belongsTo(User::class, 'validado_por');
    }

    // ── Accessors ──────────────────────────────────────────

    // URL pública del comprobante lista para mandarla a React
    public function getComprobanteUrlAttribute(): ?string
    {
        return $this->ruta_comprobante
            ? Storage::url($this->ruta_comprobante)
            : null;
    }

    // Etiqueta legible del tipo
    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo) {
            'asistente'           => 'Asistente',
            'participante_activo' => 'Participante Activo',
            'experiencia_total'   => 'Experiencia Total',
            default               => $this->tipo,
        };
    }

    // Etiqueta legible del estado con color para el badge de React
    public function getEstadoBadgeAttribute(): array
    {
        return match ($this->estado) {
            'pendiente'  => ['label' => 'Pendiente',  'color' => 'yellow'],
            'confirmado' => ['label' => 'Confirmado', 'color' => 'green'],
            'rechazado'  => ['label' => 'Rechazado',  'color' => 'red'],
            default      => ['label' => $this->estado, 'color' => 'gray'],
        };
    }
}
