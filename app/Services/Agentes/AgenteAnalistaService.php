<?php

namespace App\Services\Agentes;

use App\Models\Curso;
use App\Services\Academico\CentralizadorService;

/**
 * Preparación del Agente Analista (Etapa 2).
 * Consume exclusivamente el consolidado determinista del curso sin delegar cálculos aritméticos a la IA.
 */
class AgenteAnalistaService
{
    public function __construct(
        private readonly CentralizadorService $centralizadorService,
    ) {
    }

    public function prepararContexto(Curso $curso, ?int $periodoId = null): array
    {
        $consolidado = $this->centralizadorService->generarCentralizador($curso, $periodoId);

        $materiasCriticas = collect($consolidado['estadisticas_materias'])
            ->filter(fn (array $m) => $m['promedio_materia'] !== null)
            ->sortBy('promedio_materia')
            ->values()
            ->all();

        return [
            'agente' => 'Agente Analista',
            'etapa' => 'stage_1_ready',
            'capacidades' => [
                'deteccion_bajo_rendimiento',
                'alertas_ausentismo_y_abandono',
                'sintesis_estadistica',
                'ranking_top_5',
            ],
            'curso' => $consolidado['curso'],
            'periodo_id' => $periodoId,
            'estadisticas_globales' => $consolidado['estadisticas'],
            'top_5_mejores_promedios' => $consolidado['top_5'],
            'alertas_tempranas' => $consolidado['alertas'],
            'rendimiento_por_materia' => $materiasCriticas,
            'diagnostico_base_determinista' => $this->generarDiagnosticoBase($consolidado),
        ];
    }

    private function generarDiagnosticoBase(array $consolidado): array
    {
        $est = $consolidado['estadisticas'];
        $cursoNombre = $consolidado['curso']['nombre_completo'];

        return [
            'motor' => 'determinista_stage_1',
            'resumen' => sprintf(
                'El curso %s registra %d estudiante(s) activo(s), un promedio general de %s y una asistencia media de %.2f%%. Se identificaron %d alerta(s) temprana(s).',
                $cursoNombre,
                $est['total_estudiantes'],
                $est['promedio_general_curso'] !== null ? number_format($est['promedio_general_curso'], 2) : 'N/D',
                $est['asistencia_promedio_curso'],
                $est['total_alertas']
            ),
            'estudiantes_prioritarios' => collect($consolidado['alertas'])
                ->sortByDesc(fn (array $a) => $a['nivel_riesgo'] === 'critico' ? 1 : 0)
                ->take(5)
                ->values()
                ->all(),
        ];
    }
}
