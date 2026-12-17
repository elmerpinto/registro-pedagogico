<?php

namespace App\Services\Agentes;

use App\Models\Curso;
use App\Models\Materia;
use App\Services\Academico\CalificacionCalculatorService;
use App\Services\Academico\CentralizadorService;

/**
 * Preparación del Agente Didáctico (Etapa 2).
 * Segmenta estudiantes por nivel (refuerzo, consolidación, desafío) y describe formatos de exportación Word (.docx) y PDF.
 */
class AgenteDidacticoService
{
    public function __construct(
        private readonly CentralizadorService $centralizadorService,
        private readonly CalificacionCalculatorService $calificacionCalculator,
    ) {
    }

    public function prepararContexto(Curso $curso, ?int $materiaId = null, ?int $periodoId = null): array
    {
        $materia = $materiaId
            ? $curso->materias()->where('id', $materiaId)->first()
            : $curso->materias()->first();

        $detalleMateria = $materia
            ? $this->calificacionCalculator->calcularPromedioMateria($curso, $materia, $periodoId)
            : null;

        $segmentos = [
            'refuerzo' => [],
            'estandar' => [],
            'desafio' => [],
        ];

        if ($detalleMateria !== null) {
            $notaAprobacion = (float) $curso->nota_aprobacion;
            foreach ($detalleMateria['estudiantes'] as $est) {
                $prom = $est['promedio'];
                if ($prom === null || $prom < $notaAprobacion) {
                    $segmentos['refuerzo'][] = $est['nombre_completo'];
                } elseif ($prom >= 85.0) {
                    $segmentos['desafio'][] = $est['nombre_completo'];
                } else {
                    $segmentos['estandar'][] = $est['nombre_completo'];
                }
            }
        } else {
            $consolidado = $this->centralizadorService->generarCentralizador($curso, $periodoId);
            foreach ($consolidado['estudiantes'] as $est) {
                $prom = $est['promedio_general'];
                if ($prom === null || $prom < $curso->nota_aprobacion) {
                    $segmentos['refuerzo'][] = $est['nombre_completo'];
                } elseif ($prom >= 85.0) {
                    $segmentos['desafio'][] = $est['nombre_completo'];
                } else {
                    $segmentos['estandar'][] = $est['nombre_completo'];
                }
            }
        }

        return [
            'agente' => 'Agente Didáctico',
            'etapa' => 'stage_1_ready',
            'capacidades' => [
                'fichas_practicas',
                'evaluaciones_variantes_ab',
                'actividades_refuerzo_y_desafio',
                'exportacion_docx_y_pdf',
            ],
            'curso' => [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'nombre_completo' => $curso->nombre_completo,
                'nivel' => $curso->nivel,
            ],
            'materia_seleccionada' => $materia ? [
                'id' => $materia->id,
                'codigo' => $materia->codigo,
                'nombre' => $materia->nombre,
                'evaluaciones_registradas' => $detalleMateria['evaluaciones'] ?? [],
            ] : null,
            'segmentacion_estudiantes' => [
                'grupo_refuerzo' => $segmentos['refuerzo'],
                'grupo_estandar' => $segmentos['estandar'],
                'grupo_desafio' => $segmentos['desafio'],
            ],
            'plantillas_exportacion_soportadas' => [
                ['formato' => 'docx', 'variantes' => ['Refuerzo', 'Desafío', 'Evaluación Forma A', 'Evaluación Forma B']],
                ['formato' => 'pdf', 'variantes' => ['Refuerzo', 'Desafío', 'Evaluación Forma A', 'Evaluación Forma B']],
            ],
        ];
    }
}
