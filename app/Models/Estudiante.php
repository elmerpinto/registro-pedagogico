<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estudiante extends Model
{
    use HasFactory;

    protected $table = 'estudiantes';

    public const ESTADOS = ['activo', 'retirado', 'trasladado'];

    protected $fillable = [
        'curso_id',
        'numero_lista',
        'codigo_rude',
        'nombre_completo',
        'apellidos',
        'nombres',
        'documento_identidad',
        'genero',
        'email_apoderado',
        'telefono_apoderado',
        'direccion',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'numero_lista' => 'integer',
        ];
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class);
    }

    public function getNombreCompletoAttribute(?string $value): string
    {
        $ap = trim((string) $this->apellidos);
        $nom = trim((string) $this->nombres);

        if ($ap !== '' || $nom !== '') {
            return trim("{$ap} {$nom}");
        }

        return trim((string) $value);
    }
}
