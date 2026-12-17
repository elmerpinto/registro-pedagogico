<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Curso extends Model
{
    use HasFactory;

    protected $table = 'cursos';

    public const ANIOS_ESCOLARIDAD = [
        1 => '1° de Secundaria',
        2 => '2° de Secundaria',
        3 => '3° de Secundaria',
        4 => '4° de Secundaria',
        5 => '5° de Secundaria',
        6 => '6° de Secundaria',
    ];

    protected $fillable = [
        'codigo',
        'anio_escolaridad',
        'nombre',
        'paralelo',
        'nivel',
        'gestion',
        'turno',
        'docente_tutor_id',
        'nota_aprobacion',
        'nota_maxima',
        'umbral_asistencia_minima',
        'activo',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'anio_escolaridad' => 'integer',
            'gestion' => 'integer',
            'nota_aprobacion' => 'float',
            'nota_maxima' => 'float',
            'umbral_asistencia_minima' => 'float',
            'activo' => 'boolean',
        ];
    }

    public function scopeOrdenado($query)
    {
        return $query
            ->orderByDesc('gestion')
            ->orderBy('anio_escolaridad')
            ->orderBy('paralelo')
            ->orderBy('id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'docente_tutor_id');
    }

    public function periodos(): HasMany
    {
        return $this->hasMany(Periodo::class)->orderBy('orden');
    }

    public function materias(): HasMany
    {
        return $this->hasMany(Materia::class)->orderBy('orden');
    }

    public function estudiantes(): HasMany
    {
        return $this->hasMany(Estudiante::class)
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('numero_lista');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class)->orderBy('orden');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombre} \"{$this->paralelo}\"");
    }

    /**
     * Reordena la numeración de lista (1..N) alfabéticamente por apellidos y nombres.
     */
    public function reordenarListaEstudiantes(): void
    {
        $estudiantes = $this->estudiantes()->get()->sort(function (Estudiante $a, Estudiante $b) {
            $apA = Str::lower(Str::ascii($a->apellidos));
            $apB = Str::lower(Str::ascii($b->apellidos));
            $cmp = strcmp($apA, $apB);
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp(Str::lower(Str::ascii($a->nombres)), Str::lower(Str::ascii($b->nombres)));
        })->values();

        foreach ($estudiantes as $idx => $est) {
            $nuevoNumero = $idx + 1;
            if ((int) $est->numero_lista !== $nuevoNumero) {
                $est->update(['numero_lista' => $nuevoNumero]);
            }
        }
    }
}
