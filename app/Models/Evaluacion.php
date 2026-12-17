<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluacion extends Model
{
    use HasFactory;

    protected $table = 'evaluaciones';

    /**
     * Criterios oficiales ponderados sobre 100 puntos:
     * SER (10) + SABER (45) + HACER (40) + AUTOEVALUACIÓN (5) = 100 pts.
     */
    public const CRITERIOS_PESO = [
        'ser' => 10.00,
        'saber' => 45.00,
        'hacer' => 40.00,
        'autoevaluacion' => 5.00,
    ];

    public const CRITERIOS = [
        'ser' => 'Ser (10 pts)',
        'saber' => 'Saber (45 pts)',
        'hacer' => 'Hacer (40 pts)',
        'autoevaluacion' => 'Autoevaluación (5 pts)',
    ];

    protected $fillable = [
        'curso_id',
        'materia_id',
        'periodo_id',
        'titulo',
        'criterio',
        'fecha',
        'puntaje_maximo',
        'peso_porcentual',
        'orden',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'puntaje_maximo' => 'float',
            'peso_porcentual' => 'float',
            'orden' => 'integer',
        ];
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'evaluacion_id');
    }
}
