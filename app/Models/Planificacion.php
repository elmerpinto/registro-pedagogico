<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Planificacion extends Model
{
    protected $table = 'planificaciones';

    protected $fillable = [
        'curso_id',
        'user_id',
        'numero_pdc',
        'especialidad',
        'anio_escolaridad',
        'trimestre',
        'fecha',
        'contenidos',
        'payload_json',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
        ];
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
