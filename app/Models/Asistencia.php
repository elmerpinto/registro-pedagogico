<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencia extends Model
{
    use HasFactory;

    protected $table = 'asistencias';

    public const ESTADO_PRESENTE = 'presente';
    public const ESTADO_FALTA = 'falta';
    public const ESTADO_ATRASO = 'atraso';
    public const ESTADO_LICENCIA = 'licencia';

    public const ESTADOS = [
        self::ESTADO_PRESENTE => 'Presente',
        self::ESTADO_FALTA => 'Falta',
        self::ESTADO_ATRASO => 'Atraso',
        self::ESTADO_LICENCIA => 'Licencia',
    ];

    public const CODIGOS_CORTOS = [
        self::ESTADO_PRESENTE => 'P',
        self::ESTADO_FALTA => 'F',
        self::ESTADO_ATRASO => 'A',
        self::ESTADO_LICENCIA => 'L',
    ];

    protected $fillable = [
        'curso_id',
        'estudiante_id',
        'periodo_id',
        'fecha',
        'estado',
        'observacion',
        'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
        ];
    }

    public function setFechaAttribute($value): void
    {
        $this->attributes['fecha'] = $value instanceof Carbon
            ? $value->toDateString()
            : Carbon::parse((string) $value)->toDateString();
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
