<?php

namespace App\Services\Academico;

use App\Models\Curso;
use App\Models\Materia;

class CentralizadorService
{
    public function __construct(
        private readonly CalificacionCalculatorService $calificacionCalculator,
        private readonly AsistenciaCalculatorService $asistenciaCalculator,
    ) {
    }

    /**
     * Genera el Centralizador General del curso combinando promedios por materia,
     * promedio general, asistencia, ranking Top 5 y alertas tempranas.
     */
    public function generarCentralizador(Curso $curso, ?int $periodoId = null): array
    {
        $notaAprobacion = (float) ($curso->nota_aprobacion ?: 51.0);
        $umbralAsistencia = (float) ($curso->umbral_asistencia_minima ?: 80.0);

        $materias = $curso->materias()
            ->where('activa', true)
            ->orderBy('orden')
            ->get();

        $estudiantes = $curso->estudiantes()
            ->where('estado', 'activo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('numero_lista')
            ->get();

        $asistenciasResumen = $this->asistenciaCalculator->calcularResumenGeneral($curso, $periodoId);

        $calculosPorMateria = [];
        $estadisticasMaterias = [];

        foreach ($materias as $materia) {
            $calculo = $this->calificacionCalculator->calcularPromedioMateria($curso, $materia, $periodoId);
            $calculosPorMateria[$materia->id] = collect($calculo['estudiantes'])->keyBy('estudiante_id');
            $estadisticasMaterias[] = [
                'materia_id' => $materia->id,
                'codigo' => $materia->codigo,
                'nombre' => $materia->nombre,
                'docente' => $materia->docente_display,
                'promedio_materia' => $calculo['estadisticas']['promedio_materia'],
                'nota_mas_alta' => $calculo['estadisticas']['nota_mas_alta'],
                'nota_mas_baja' => $calculo['estadisticas']['nota_mas_baja'],
                'cantidad_aprobados' => $calculo['estadisticas']['cantidad_aprobados'],
                'cantidad_reprobados' => $calculo['estadisticas']['cantidad_reprobados'],
                'tasa_aprobacion' => $calculo['estadisticas']['tasa_aprobacion'],
            ];
        }

        $filas = [];
        $alertas = [];

        foreach ($estudiantes as $estudiante) {
            $promediosMaterias = [];
            $notasParaPromedioGeneral = [];
            $materiasAprobadas = 0;
            $materiasReprobadas = 0;

            foreach ($materias as $materia) {
                $datoEstudianteMateria = $calculosPorMateria[$materia->id]->get($estudiante->id);
                $prom = $datoEstudianteMateria['promedio'] ?? null;
                $aprobado = $prom !== null ? $prom >= $notaAprobacion : null;

                if ($prom !== null) {
                    $notasParaPromedioGeneral[] = $prom;
                    if ($aprobado) {
                        $materiasAprobadas++;
                    } else {
                        $materiasReprobadas++;
                    }
                }

                $promediosMaterias[$materia->id] = [
                    'materia_id' => $materia->id,
                    'codigo' => $materia->codigo,
                    'promedio' => $prom,
                    'aprobado' => $aprobado,
                ];
            }

            $promedioGeneral = count($notasParaPromedioGeneral) > 0
                ? round(array_sum($notasParaPromedioGeneral) / count($notasParaPromedioGeneral), 2)
                : null;

            $asist = $asistenciasResumen[$estudiante->id] ?? [
                'presentes' => 0,
                'faltas' => 0,
                'atrasos' => 0,
                'licencias' => 0,
                'total_registros' => 0,
                'porcentaje_asistencia' => 100.00,
                'porcentaje_asistencia_estricto' => 100.00,
                'en_riesgo_ausentismo' => false,
            ];

            $situacion = $this->determinarSituacion(
                $promedioGeneral,
                $materiasReprobadas,
                $asist['en_riesgo_ausentismo'],
                $notaAprobacion
            );

            $motivosAlerta = $this->evaluarAlertas(
                $promedioGeneral,
                $materiasReprobadas,
                $asist,
                $notaAprobacion,
                $umbralAsistencia
            );

            if (! empty($motivosAlerta)) {
                $alertas[] = [
                    'estudiante_id' => $estudiante->id,
                    'numero_lista' => $estudiante->numero_lista,
                    'nombre_completo' => $estudiante->nombre_completo,
                    'promedio_general' => $promedioGeneral,
                    'porcentaje_asistencia' => $asist['porcentaje_asistencia'],
                    'faltas' => $asist['faltas'],
                    'materias_reprobadas' => $materiasReprobadas,
                    'nivel_riesgo' => ($promedioGeneral !== null && $promedioGeneral < $notaAprobacion && $asist['en_riesgo_ausentismo'])
                        ? 'critico'
                        : 'moderado',
                    'motivos' => $motivosAlerta,
                ];
            }

            $filas[] = [
                'estudiante_id' => $estudiante->id,
                'numero_lista' => $estudiante->numero_lista,
                'codigo_rude' => $estudiante->codigo_rude,
                'nombre_completo' => $estudiante->nombre_completo,
                'apellidos' => $estudiante->apellidos,
                'nombres' => $estudiante->nombres,
                'promedios_por_materia' => $promediosMaterias,
                'promedio_general' => $promedioGeneral,
                'valoracion_cualitativa' => CalificacionCalculatorService::valoracionCualitativa($promedioGeneral),
                'materias_evaluadas' => count($notasParaPromedioGeneral),
                'materias_aprobadas' => $materiasAprobadas,
                'materias_reprobadas' => $materiasReprobadas,
                'asistencia' => $asist,
                'situacion' => $situacion,
                'puesto' => null,
            ];
        }

        // Calcular ranking determinista (puesto 1..N)
        $ordenadosParaRanking = collect($filas)
            ->filter(fn (array $f) => $f['promedio_general'] !== null)
            ->sort(function (array $a, array $b) {
                $cmp = $b['promedio_general'] <=> $a['promedio_general'];
                if ($cmp !== 0) {
                    return $cmp;
                }
                $cmpAsist = $b['asistencia']['porcentaje_asistencia'] <=> $a['asistencia']['porcentaje_asistencia'];
                if ($cmpAsist !== 0) {
                    return $cmpAsist;
                }

                return strcmp($a['apellidos'], $b['apellidos']);
            })
            ->values();

        $mapaPuestos = [];
        foreach ($ordenadosParaRanking as $idx => $item) {
            $mapaPuestos[$item['estudiante_id']] = $idx + 1;
        }

        foreach ($filas as &$fila) {
            $fila['puesto'] = $mapaPuestos[$fila['estudiante_id']] ?? null;
        }
        unset($fila);

        $top5 = $ordenadosParaRanking->take(5)->map(function (array $item, int $idx) {
            return [
                'puesto' => $idx + 1,
                'estudiante_id' => $item['estudiante_id'],
                'numero_lista' => $item['numero_lista'],
                'nombre_completo' => $item['nombre_completo'],
                'promedio_general' => $item['promedio_general'],
                'porcentaje_asistencia' => $item['asistencia']['porcentaje_asistencia'],
                'materias_aprobadas' => $item['materias_aprobadas'],
            ];
        })->values()->all();

        $promediosGeneralesValidos = collect($filas)
            ->pluck('promedio_general')
            ->filter(fn ($v) => $v !== null);

        $asistenciasValidas = collect($filas)
            ->map(fn (array $f) => $f['asistencia']['porcentaje_asistencia']);

        return [
            'curso' => [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'nombre' => $curso->nombre,
                'paralelo' => $curso->paralelo,
                'nombre_completo' => $curso->nombre_completo,
                'nivel' => $curso->nivel,
                'gestion' => $curso->gestion,
                'turno' => $curso->turno,
                'nota_aprobacion' => $notaAprobacion,
                'nota_maxima' => (float) $curso->nota_maxima,
                'umbral_asistencia_minima' => $umbralAsistencia,
            ],
            'periodo_id' => $periodoId,
            'materias' => $materias->map(fn ($m) => [
                'id' => $m->id,
                'codigo' => $m->codigo,
                'nombre' => $m->nombre,
                'docente' => $m->docente_display,
            ])->values()->all(),
            'estudiantes' => $filas,
            'top_5' => $top5,
            'alertas' => $alertas,
            'estadisticas_materias' => $estadisticasMaterias,
            'estadisticas' => [
                'total_estudiantes' => count($filas),
                'total_materias' => $materias->count(),
                'promedio_general_curso' => $promediosGeneralesValidos->isNotEmpty()
                    ? round($promediosGeneralesValidos->avg(), 2)
                    : null,
                'asistencia_promedio_curso' => $asistenciasValidas->isNotEmpty()
                    ? round($asistenciasValidas->avg(), 2)
                    : 100.00,
                'aprobados_general' => collect($filas)->where('situacion', 'Aprobado')->count(),
                'en_riesgo_total' => collect($filas)->where('situacion', 'En riesgo')->count(),
                'reprobados_general' => collect($filas)->where('situacion', 'Reprobado')->count(),
                'total_alertas' => count($alertas),
            ],
        ];
    }

    /**
     * Genera el Centralizador Anual por Trimestres (1º Trimestre, 2º Trimestre, 3º Trimestre, Anual y Estado)
     * con Evaluación Maestro (95), Autoevaluación (5), Promedio Trimestral (100) y Valoración Cualitativa (ED/DA/DO/DP).
     */
    public function generarCentralizadorTrimestral(Curso $curso, ?Materia $materia = null): array
    {
        $notaAprobacion = (float) ($curso->nota_aprobacion ?: 51.0);
        $periodos = $curso->periodos()->orderBy('orden')->get();
        $materias = $materia
            ? collect([$materia])
            : $curso->materias()->where('activa', true)->orderBy('orden')->get();

        $estudiantes = $curso->estudiantes()
            ->where('estado', 'activo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('numero_lista')
            ->get();

        // [periodo_id][materia_id][estudiante_id] => fila de cálculo
        $matrizCalculo = [];
        foreach ($periodos as $per) {
            foreach ($materias as $mat) {
                $calc = $this->calificacionCalculator->calcularPromedioMateria($curso, $mat, $per->id);
                $matrizCalculo[$per->id][$mat->id] = collect($calc['estudiantes'])->keyBy('estudiante_id');
            }
        }

        $filas = [];
        foreach ($estudiantes as $est) {
            $datosPeriodos = [];
            $promediosTrimestralesValidos = [];

            foreach ($periodos as $per) {
                $maestros = [];
                $autos = [];
                $totales = [];

                foreach ($materias as $mat) {
                    $filaEstMat = $matrizCalculo[$per->id][$mat->id]->get($est->id);
                    if ($filaEstMat && $filaEstMat['promedio'] !== null) {
                        $totales[] = $filaEstMat['promedio'];
                        if ($filaEstMat['evaluacion_maestro'] !== null) {
                            $maestros[] = $filaEstMat['evaluacion_maestro'];
                        }
                        if ($filaEstMat['autoevaluacion'] !== null) {
                            $autos[] = $filaEstMat['autoevaluacion'];
                        }
                    }
                }

                $promTrim = count($totales) > 0 ? round(array_sum($totales) / count($totales), 2) : null;
                $evalMaestro = count($maestros) > 0 ? round(array_sum($maestros) / count($maestros), 2) : null;
                $autoEval = count($autos) > 0 ? round(array_sum($autos) / count($autos), 2) : null;

                if ($promTrim !== null) {
                    $promediosTrimestralesValidos[] = $promTrim;
                }

                $datosPeriodos[$per->id] = [
                    'periodo_id' => $per->id,
                    'evaluacion_maestro' => $evalMaestro,
                    'autoevaluacion' => $autoEval,
                    'promedio_trimestral' => $promTrim,
                    'valoracion_cualitativa' => CalificacionCalculatorService::valoracionCualitativa($promTrim),
                ];
            }

            $promedioAnual = count($promediosTrimestralesValidos) > 0
                ? round(array_sum($promediosTrimestralesValidos) / count($promediosTrimestralesValidos), 2)
                : null;

            $estado = 'SIN NOTAS';
            if ($promedioAnual !== null) {
                $estado = $promedioAnual >= $notaAprobacion ? 'APROBADO' : 'REPROBADO';
            }

            $filas[] = [
                'estudiante_id' => $est->id,
                'numero_lista' => $est->numero_lista,
                'apellidos' => $est->apellidos,
                'nombres' => $est->nombres,
                'nombre_completo' => $est->nombre_completo,
                'periodos' => $datosPeriodos,
                'anual' => [
                    'promedio_total' => $promedioAnual,
                    'valoracion_cualitativa' => CalificacionCalculatorService::valoracionCualitativa($promedioAnual),
                ],
                'estado' => $estado,
            ];
        }

        return [
            'curso' => $curso,
            'materia' => $materia,
            'periodos' => $periodos,
            'estudiantes' => $filas,
        ];
    }

    private function determinarSituacion(
        ?float $promedioGeneral,
        int $materiasReprobadas,
        bool $enRiesgoAusentismo,
        float $notaAprobacion
    ): string {
        if ($promedioGeneral === null) {
            return 'Sin calificaciones';
        }

        if ($promedioGeneral < $notaAprobacion) {
            return 'Reprobado';
        }

        if ($materiasReprobadas > 0 || $enRiesgoAusentismo) {
            return 'En riesgo';
        }

        return 'Aprobado';
    }

    private function evaluarAlertas(
        ?float $promedioGeneral,
        int $materiasReprobadas,
        array $asist,
        float $notaAprobacion,
        float $umbralAsistencia
    ): array {
        $motivos = [];

        if ($promedioGeneral !== null && $promedioGeneral < $notaAprobacion) {
            $motivos[] = "Promedio general ({$promedioGeneral}) debajo de la nota mínima ({$notaAprobacion})";
        }

        if ($materiasReprobadas > 0) {
            $motivos[] = "{$materiasReprobadas} materia(s) reprobada(s)";
        }

        if ($asist['en_riesgo_ausentismo']) {
            $motivos[] = "Asistencia ({$asist['porcentaje_asistencia']}%) por debajo del umbral ({$umbralAsistencia}%)";
        }

        if (($asist['faltas'] ?? 0) >= 3) {
            $motivos[] = "{$asist['faltas']} faltas acumuladas (riesgo de ausentismo)";
        }

        return $motivos;
    }
}
