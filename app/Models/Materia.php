<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materia extends Model
{
    use HasFactory;

    protected $table = 'materias';

    protected $fillable = [
        'curso_id',
        'codigo',
        'nombre',
        'area',
        'docente_id',
        'docente_nombre',
        'horas_semanales',
        'orden',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'horas_semanales' => 'integer',
            'orden' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'docente_id');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class)->orderBy('orden');
    }

    public function getDocenteDisplayAttribute(): string
    {
        return $this->docente?->name ?? $this->docente_nombre ?? 'Sin asignar';
    }
}
