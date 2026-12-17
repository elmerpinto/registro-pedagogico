<?php

namespace App\Providers;

use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }
        View::composer(['layouts.*', 'dashboard.*', 'cursos.*', 'auth.*', 'pdf.*'], function ($view): void {
            $configInstitucional = Schema::hasTable('configuraciones_institucionales')
                ? ConfiguracionInstitucional::actual()
                : new ConfiguracionInstitucional([
                    'nombre_docente' => 'Prof. Valeria Rojas Paredes',
                    'especialidad' => 'Educación Secundaria',
                    'unidad_educativa' => 'Unidad Educativa Institucional',
                    'distrito_educativo' => 'Distrito Educativo Central',
                    'director' => 'Lic. Carlos Mendoza Quispe',
                    'gestion_actual' => (int) date('Y'),
                ]);

            $cursosSidebar = Schema::hasTable('cursos')
                ? Curso::query()
                    ->where('activo', true)
                    ->ordenado()
                    ->get(['id', 'codigo', 'anio_escolaridad', 'nombre', 'paralelo', 'gestion'])
                : collect();

            $view->with([
                'cursosSidebar' => $cursosSidebar,
                'configInstitucional' => $configInstitucional,
            ]);
        });
    }
}
