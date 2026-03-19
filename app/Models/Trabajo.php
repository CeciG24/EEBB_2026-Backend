<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Trabajo extends Model
{
    protected $table = 'trabajos';

    protected $fillable = [
        'user_id',
        'tipo_convocatoria',
        'ruta_archivo',
        'estado',
        'comentario_admin',
        'fecha_revision',
        'revisado_por',
    ];

    protected $appends = [
        'archivo_url',
        'tipo_label',
    ];

    protected $casts = [
        'fecha_revision' => 'datetime',
    ];

    public function alumno()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function revisor()
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function getArchivoUrlAttribute(): ?string
    {
        if (!$this->ruta_archivo) {
            return null;
        }

        return url(Storage::url($this->ruta_archivo));
    }

    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo_convocatoria) {
            'concurso_carteles' => 'Concurso de Carteles',
            'feria_innovacion'  => 'Feria de Innovación',
            'muro_arte'         => 'Muro de Arte',
            default             => $this->tipo_convocatoria,
        };
    }
}
