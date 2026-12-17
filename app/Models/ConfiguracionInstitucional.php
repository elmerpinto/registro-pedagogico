<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionInstitucional extends Model
{
    protected $table = 'configuraciones_institucionales';

    protected $fillable = [
        'nombre_docente',
        'especialidad',
        'unidad_educativa',
        'distrito_educativo',
        'director',
        'gestion_actual',
    ];

    protected function casts(): array
    {
        return [
            'gestion_actual' => 'integer',
        ];
    }

    public static function actual(): self
    {
        return static::query()->first() ?? static::query()->create([
            'nombre_docente' => 'Prof. Valeria Rojas Paredes',
            'especialidad' => 'Educación Secundaria Comunitaria Productiva',
            'unidad_educativa' => 'U.E. Técnico Humanística Simón Bolívar',
            'distrito_educativo' => 'Distrito Educativo Central',
            'director' => 'Lic. Carlos Mendoza Quispe',
            'gestion_actual' => (int) date('Y'),
        ]);
    }
}
