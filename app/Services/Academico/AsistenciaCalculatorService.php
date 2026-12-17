<?php

namespace App\Services\Academico;

use App\Models\Asistencia;
use App\Models\Curso;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AsistenciaCalculatorService
{
    public function calcularMensual(Curso $curso, int $anio, int $mes): array
    {
        $inicioMes = Carbon::create($anio, $mes, 1)->startOfDay();
        $finMes = $inicioMes->copy()->endOfMonth();
        $diasEnMes = $inicioMes->daysInMonth;

        $estudiantes = $curso->estudiantes()
            ->where('estado', 'activo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('numero_lista')
            ->get();

        $asistencias = Asistencia::query()
            ->where('curso_id', $curso->id)
            ->whereDate('fecha', '>=', $inicioMes->toDateString())
            ->whereDate('fecha', '<=', $finMes->toDateString())
            ->get();

        $porEstudiante = $asistencias->groupBy('estudiante_id');

        $dias = [];
        for ($dia = 1; $dia <= $diasEnMes; $dia++) {
            $fecha = Carbon::create($anio, $mes, $dia);
            $dias[] = [
                'dia' => $dia,
                'fecha' => $fecha->toDateString(),
                'dia_semana' => $this->abreviaturaDia($fecha->dayOfWeekIso),
                'es_fin_semana' => $fecha->isWeekend(),
            ];
        }

        $filas = [];
        $acumuladoPorcentajes = [];
        $totalFaltasCurso = 0;
        $estudiantesEnRiesgo = 0;

        foreach ($estudiantes as $estudiante) {
            $registrosEst = $porEstudiante->get($estudiante->id, collect());
            $porFecha = [];
            foreach ($registrosEst as $reg) {
                $fechaKey = Carbon::parse($reg->fecha)->toDateString();
                $porFecha[$fechaKey] = [
                    'estado' => $reg->estado,
                    'codigo' => Asistencia::CODIGOS_CORTOS[$reg->estado] ?? '?',
                    'observacion' => $reg->observacion,
                ];
            }

            $resumen = $this->resumirColeccion($registrosEst, $curso->umbral_asistencia_minima);
            $totalFaltasCurso += $resumen['faltas'];
            if ($resumen['en_riesgo_ausentismo']) {
                $estudiantesEnRiesgo++;
            }
            if ($resumen['total_registros'] > 0) {
                $acumuladoPorcentajes[] = $resumen['porcentaje_asistencia'];
            }

            $filas[] = [
                'estudiante_id' => $estudiante->id,
                'numero_lista' => $estudiante->numero_lista,
                'nombre_completo' => $estudiante->nombre_completo,
                'apellidos' => $estudiante->apellidos,
                'nombres' => $estudiante->nombres,
                'dias' => $porFecha,
                'resumen' => $resumen,
            ];
        }

        $promedioAsistenciaCurso = count($acumuladoPorcentajes) > 0
            ? round(array_sum($acumuladoPorcentajes) / count($acumuladoPorcentajes), 2)
            : 100.00;

        return [
            'curso_id' => $curso->id,
            'anio' => $anio,
            'mes' => $mes,
            'mes_nombre' => $this->nombreMes($mes),
            'umbral_asistencia_minima' => (float) $curso->umbral_asistencia_minima,
            'dias' => $dias,
            'estudiantes' => $filas,
            'resumen_curso' => [
                'total_estudiantes' => $estudiantes->count(),
                'promedio_asistencia' => $promedioAsistenciaCurso,
                'total_faltas' => $totalFaltasCurso,
                'estudiantes_en_riesgo' => $estudiantesEnRiesgo,
                'total_registros' => $asistencias->count(),
            ],
        ];
    }

    public function calcularResumenGeneral(Curso $curso, ?int $periodoId = null): array
    {
        $estudiantes = $curso->estudiantes()
            ->where('estado', 'activo')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('numero_lista')
            ->get();

        $query = Asistencia::query()->where('curso_id', $curso->id);
        if ($periodoId !== null) {
            $query->where('periodo_id', $periodoId);
        }

        $porEstudiante = $query->get()->groupBy('estudiante_id');

        $resultado = [];
        foreach ($estudiantes as $estudiante) {
            $registros = $porEstudiante->get($estudiante->id, collect());
            $resultado[$estudiante->id] = $this->resumirColeccion(
                $registros,
                (float) $curso->umbral_asistencia_minima
            );
        }

        return $resultado;
    }

    private function resumirColeccion(Collection $registros, float $umbralMinimo): array
    {
        $presentes = $registros->where('estado', Asistencia::ESTADO_PRESENTE)->count();
        $faltas = $registros->where('estado', Asistencia::ESTADO_FALTA)->count();
        $atrasos = $registros->where('estado', Asistencia::ESTADO_ATRASO)->count();
        $licencias = $registros->where('estado', Asistencia::ESTADO_LICENCIA)->count();
        $total = $presentes + $faltas + $atrasos + $licencias;

        $asistidosConLicencia = $presentes + $atrasos + $licencias;
        $asistidosEstrictos = $presentes + $atrasos;

        $porcentaje = $total > 0
            ? round(($asistidosConLicencia / $total) * 100, 2)
            : 100.00;

        $porcentajeEstricto = $total > 0
            ? round(($asistidosEstrictos / $total) * 100, 2)
            : 100.00;

        return [
            'presentes' => $presentes,
            'faltas' => $faltas,
            'atrasos' => $atrasos,
            'licencias' => $licencias,
            'total_registros' => $total,
            'porcentaje_asistencia' => $porcentaje,
            'porcentaje_asistencia_estricto' => $porcentajeEstricto,
            'en_riesgo_ausentismo' => $total > 0 && $porcentaje < $umbralMinimo,
        ];
    }

    private function abreviaturaDia(int $dayOfWeekIso): string
    {
        return match ($dayOfWeekIso) {
            1 => 'Lu',
            2 => 'Ma',
            3 => 'Mi',
            4 => 'Ju',
            5 => 'Vi',
            6 => 'Sá',
            7 => 'Do',
            default => '',
        };
    }

    private function nombreMes(int $mes): string
    {
        return match ($mes) {
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
            default => 'Mes',
        };
    }
}
