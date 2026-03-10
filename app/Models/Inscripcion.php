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
        if (!$this->ruta_comprobante) {
            \Log::info('[Inscripcion] ruta_comprobante es nulo para id:', ['id' => $this->id]);
            return null;
        }

        // Generar URL relativa con Storage::url()
        $relativeUrl = Storage::url($this->ruta_comprobante);
        
        // Convertir a URL absoluta (http://localhost:8000/storage/...)
        // Esto es importante para que React (en localhost:3001) pueda acceder
        $absoluteUrl = url($relativeUrl);
        
        \Log::info('[Inscripcion] Generando URL del comprobante', [
            'id' => $this->id,
            'ruta_comprobante' => $this->ruta_comprobante,
            'relative_url' => $relativeUrl,
            'absolute_url' => $absoluteUrl,
            'file_exists' => Storage::disk('public')->exists($this->ruta_comprobante),
        ]);

        return $absoluteUrl;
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
