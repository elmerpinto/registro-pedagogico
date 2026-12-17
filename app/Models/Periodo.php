<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Periodo extends Model
{
    use HasFactory;

    protected $table = 'periodos';

    protected $fillable = [
        'curso_id',
        'codigo',
        'nombre',
        'orden',
        'peso_porcentual',
        'fecha_inicio',
        'fecha_fin',
        'activo',
        'cerrado',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'peso_porcentual' => 'float',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'activo' => 'boolean',
            'cerrado' => 'boolean',
        ];
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class)->orderBy('orden');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }
}
