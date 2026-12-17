<?php

namespace App\Services\Academico;

use App\Models\Calificacion;
use App\Models\Curso;
use App\Models\Evaluacion;
use App\Models\Materia;
use App\Models\Periodo;
use Illuminate\Support\Collection;

class CalificacionCalculatorService
{
    public static function valoracionCualitativa(?float $nota): ?string
    {
        if ($nota === null) {
            return null;
        }

        if ($nota >= 85.0) {
            return 'DP';
        }
        if ($nota >= 69.0) {
            return 'DO';
        }
        if ($nota >= 51.0) {
            return 'DA';
        }

        return 'ED';
    }

    /**
     * Ya NO crea columnas por defecto con nombres genéricos; las actividades
     * se muestran únicamente cuando el docente registra el nombre de cada actividad.
     */
    public function asegurarEvaluacionesOficiales(Curso $curso, Materia $materia, Periodo $periodo): void
    {
        // Intencionalmente sin columnas automáticas en blanco.
    }

    /**
     * Calcula de forma determinista las notas y promedios en enteros (sin decimales),
     * siguiendo la estructura oficial:
     * - Evaluación del Maestro (95 pts) = Promedio SER (10) + Promedio SABER (45) + Promedio HACER (40)
     * - Autoevaluación (5 pts)
     * - Promedio Total (100 pts) = Evaluación del Maestro + Autoevaluación
     */
    public function calcularPromedioMateria(Curso $curso, Materia $materia, ?int $periodoId = null): array
    {
        $notaMaximaCurso = (float) ($curso->nota_maxima ?: 100.0);
        $notaAprobacion = (float) ($curso->nota_aprobacion ?: 51.0);

        $estudiantes = $curso->estudiantes()
            ->where('estado', 'activo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('numero_lista')
            ->get();

        $evaluacionesQuery = Evaluacion::query()
            ->where('curso_id', $curso->id)
            ->where('materia_id', $materia->id)
            ->orderBy('periodo_id')
            ->orderBy('orden')
            ->orderBy('id');

        if ($periodoId !== null) {
            $evaluacionesQuery->where('periodo_id', $periodoId);
        }

        $evaluaciones = $evaluacionesQuery->get();
        $evaluacionIds = $evaluaciones->pluck('id');

        $calificaciones = $evaluacionIds->isNotEmpty()
            ? Calificacion::query()->whereIn('evaluacion_id', $evaluacionIds)->get()
            : collect();

        $mapaCalificaciones = [];
        foreach ($calificaciones as $cal) {
            $mapaCalificaciones[$cal->estudiante_id][$cal->evaluacion_id] = $cal;
        }

        $periodosEvaluados = $evaluaciones->groupBy('periodo_id');
        $pesosPeriodos = Periodo::query()
            ->where('curso_id', $curso->id)
            ->pluck('peso_porcentual', 'id');

        $filas = [];
        $promediosValidos = [];
        $aprobados = 0;
        $reprobados = 0;

        foreach ($estudiantes as $estudiante) {
            $notasEvaluaciones = [];
            $cantidadCalificadas = 0;

            foreach ($evaluaciones as $eval) {
                $registro = $mapaCalificaciones[$estudiante->id][$eval->id] ?? null;
                $notaRaw = $registro?->nota;
                if ($notaRaw !== null) {
                    $cantidadCalificadas++;
                }

                $notasEvaluaciones[$eval->id] = [
                    'nota' => $notaRaw !== null ? (int) round((float) $notaRaw) : null,
                    'observacion' => $registro?->observacion,
                ];
            }

            $desgloseDimensiones = [
                'ser' => null,
                'saber' => null,
                'hacer' => null,
                'autoevaluacion' => null,
            ];

            $evaluacionMaestro = null;
            $promedio = null;

            if ($periodoId !== null) {
                $calculoPeriodo = $this->calcularDimensionesPeriodo(
                    $evaluaciones,
                    $mapaCalificaciones[$estudiante->id] ?? []
                );
                $desgloseDimensiones = $calculoPeriodo['dimensiones'];
                $evaluacionMaestro = $calculoPeriodo['evaluacion_maestro'];
                $promedio = $calculoPeriodo['total'];
            } else {
                $totalesPorPeriodo = [];
                $maestroPorPeriodo = [];
                $acumDimensiones = ['ser' => [], 'saber' => [], 'hacer' => [], 'autoevaluacion' => []];
                $sumaPonderadaPeriodos = 0.0;
                $sumaPesosPeriodos = 0.0;

                foreach ($periodosEvaluados as $pId => $evalsPeriodo) {
                    $calcP = $this->calcularDimensionesPeriodo(
                        $evalsPeriodo,
                        $mapaCalificaciones[$estudiante->id] ?? []
                    );
                    if ($calcP['total'] !== null) {
                        $totalesPorPeriodo[] = $calcP['total'];
                        if ($calcP['evaluacion_maestro'] !== null) {
                            $maestroPorPeriodo[] = $calcP['evaluacion_maestro'];
                        }
                        $pesoP = (float) ($pesosPeriodos[$pId] ?? 0);
                        if ($pesoP > 0) {
                            $sumaPonderadaPeriodos += $calcP['total'] * $pesoP;
                            $sumaPesosPeriodos += $pesoP;
                        }
                        foreach ($acumDimensiones as $dim => &$vals) {
                            if ($calcP['dimensiones'][$dim] !== null) {
                                $vals[] = $calcP['dimensiones'][$dim];
                            }
                        }
                        unset($vals);
                    }
                }

                if (count($totalesPorPeriodo) > 0) {
                    $promedio = $sumaPesosPeriodos > 0
                        ? (float) round($sumaPonderadaPeriodos / $sumaPesosPeriodos)
                        : (float) round(array_sum($totalesPorPeriodo) / count($totalesPorPeriodo));

                    $evaluacionMaestro = count($maestroPorPeriodo) > 0
                        ? (float) round(array_sum($maestroPorPeriodo) / count($maestroPorPeriodo))
                        : null;

                    foreach ($acumDimensiones as $dim => $vals) {
                        $desgloseDimensiones[$dim] = count($vals) > 0
                            ? (float) round(array_sum($vals) / count($vals))
                            : null;
                    }
                }
            }

            if ($promedio !== null) {
                $promediosValidos[] = $promedio;
                if ($promedio >= $notaAprobacion) {
                    $aprobados++;
                } else {
                    $reprobados++;
                }
            }

            $filas[] = [
                'estudiante_id' => $estudiante->id,
                'numero_lista' => $estudiante->numero_lista,
                'apellidos' => $estudiante->apellidos,
                'nombres' => $estudiante->nombres,
                'nombre_completo' => $estudiante->nombre_completo,
                'notas' => $notasEvaluaciones,
                'dimensiones' => $desgloseDimensiones,
                'evaluacion_maestro' => $evaluacionMaestro,
                'autoevaluacion' => $desgloseDimensiones['autoevaluacion'],
                'evaluaciones_calificadas' => $cantidadCalificadas,
                'total_evaluaciones' => $evaluaciones->count(),
                'promedio' => $promedio,
                'valoracion_cualitativa' => self::valoracionCualitativa($promedio),
                'aprobado' => $promedio !== null ? $promedio >= $notaAprobacion : null,
            ];
        }

        $totalEvaluados = count($promediosValidos);

        return [
            'curso_id' => $curso->id,
            'materia_id' => $materia->id,
            'materia_nombre' => $materia->nombre,
            'materia_codigo' => $materia->codigo,
            'periodo_id' => $periodoId,
            'nota_aprobacion' => $notaAprobacion,
            'nota_maxima' => $notaMaximaCurso,
            'criterios_peso' => Evaluacion::CRITERIOS_PESO,
            'evaluaciones' => $evaluaciones->map(fn (Evaluacion $e) => [
                'id' => $e->id,
                'periodo_id' => $e->periodo_id,
                'titulo' => $e->titulo,
                'criterio' => $e->criterio,
                'fecha' => $e->fecha?->toDateString(),
                'puntaje_maximo' => (float) $e->puntaje_maximo,
                'peso_porcentual' => (float) $e->peso_porcentual,
                'orden' => $e->orden,
            ])->values()->all(),
            'estudiantes' => $filas,
            'estadisticas' => [
                'total_estudiantes' => $estudiantes->count(),
                'estudiantes_calificados' => $totalEvaluados,
                'promedio_materia' => $totalEvaluados > 0 ? round(array_sum($promediosValidos) / $totalEvaluados, 2) : null,
                'nota_mas_alta' => $totalEvaluados > 0 ? max($promediosValidos) : null,
                'nota_mas_baja' => $totalEvaluados > 0 ? min($promediosValidos) : null,
                'cantidad_aprobados' => $aprobados,
                'cantidad_reprobados' => $reprobados,
                'tasa_aprobacion' => $totalEvaluados > 0 ? round(($aprobados / $totalEvaluados) * 100, 2) : 0.0,
            ],
        ];
    }

    private function calcularDimensionesPeriodo(Collection $evaluacionesPeriodo, array $calificacionesEst): array
    {
        $dimensiones = [
            'ser' => null,
            'saber' => null,
            'hacer' => null,
            'autoevaluacion' => null,
        ];

        $sumaTotal = 0.0;
        $sumaMaestro = 0.0;
        $hayNotas = false;
        $hayNotasMaestro = false;

        foreach (Evaluacion::CRITERIOS_PESO as $criterio => $puntajeObjetivo) {
            $evalsCriterio = $evaluacionesPeriodo->where('criterio', $criterio);
            if ($evalsCriterio->isEmpty()) {
                continue;
            }

            $ratios = [];
            foreach ($evalsCriterio as $eval) {
                $cal = $calificacionesEst[$eval->id] ?? null;
                if ($cal === null || $cal->nota === null) {
                    continue;
                }
                $max = (float) ($eval->puntaje_maximo ?: $puntajeObjetivo);
                $ratios[] = $max > 0 ? min(1.0, max(0.0, (float) $cal->nota / $max)) : 0.0;
            }

            if (count($ratios) > 0) {
                $promedioRatio = array_sum($ratios) / count($ratios);
                $puntos = (float) round($promedioRatio * $puntajeObjetivo);
                $dimensiones[$criterio] = $puntos;
                $sumaTotal += $puntos;
                $hayNotas = true;

                if ($criterio !== 'autoevaluacion') {
                    $sumaMaestro += $puntos;
                    $hayNotasMaestro = true;
                }
            }
        }

        return [
            'dimensiones' => $dimensiones,
            'evaluacion_maestro' => $hayNotasMaestro ? min(95.0, $sumaMaestro) : null,
            'total' => $hayNotas ? min(100.0, $sumaTotal) : null,
        ];
    }
}
