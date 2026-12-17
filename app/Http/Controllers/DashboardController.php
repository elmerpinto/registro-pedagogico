<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Services\Academico\CentralizadorService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(CentralizadorService $centralizadorService): View
    {
        $cursos = Curso::query()
            ->with('tutor')
            ->withCount([
                'estudiantes as estudiantes_activos_count' => fn ($q) => $q->where('estado', 'activo'),
                'materias as materias_activas_count' => fn ($q) => $q->where('activa', true),
                'periodos',
            ])
            ->where('activo', true)
            ->ordenado()
            ->get();

        $resumenCursos = [];
        $totalEstudiantes = 0;
        $totalAlertas = 0;
        $promediosCursos = [];
        $asistenciasCursos = [];
        $alertasDestacadas = [];

        foreach ($cursos as $curso) {
            $consolidado = $centralizadorService->generarCentralizador($curso);
            $est = $consolidado['estadisticas'];

            $totalEstudiantes += $est['total_estudiantes'];
            $totalAlertas += $est['total_alertas'];

            if ($est['promedio_general_curso'] !== null) {
                $promediosCursos[] = $est['promedio_general_curso'];
            }
            $asistenciasCursos[] = $est['asistencia_promedio_curso'];

            foreach ($consolidado['alertas'] as $alerta) {
                $alerta['curso_nombre'] = $curso->nombre_completo;
                $alerta['curso_id'] = $curso->id;
                $alertasDestacadas[] = $alerta;
            }

            $resumenCursos[$curso->id] = [
                'estadisticas' => $est,
                'top_1' => $consolidado['top_5'][0] ?? null,
            ];
        }

        $kpis = [
            'total_cursos' => $cursos->count(),
            'total_estudiantes' => $totalEstudiantes,
            'promedio_institucional' => count($promediosCursos) > 0
                ? round(array_sum($promediosCursos) / count($promediosCursos), 2)
                : null,
            'asistencia_institucional' => count($asistenciasCursos) > 0
                ? round(array_sum($asistenciasCursos) / count($asistenciasCursos), 2)
                : 100.00,
            'total_alertas' => $totalAlertas,
        ];

        return view('dashboard.index', [
            'cursos' => $cursos,
            'resumenCursos' => $resumenCursos,
            'kpis' => $kpis,
            'aniosEscolaridad' => Curso::ANIOS_ESCOLARIDAD,
            'alertasDestacadas' => collect($alertasDestacadas)
                ->sortByDesc(fn (array $a) => $a['nivel_riesgo'] === 'critico' ? 1 : 0)
                ->take(6)
                ->values(),
        ]);
    }
}
