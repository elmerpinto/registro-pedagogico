<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Models\Materia;
use App\Services\Academico\AsistenciaCalculatorService;
use App\Services\Academico\CalificacionCalculatorService;
use App\Services\Academico\CentralizadorService;
use App\Services\Agentes\AgenteAnalistaService;
use App\Services\Agentes\AgenteDidacticoService;
use App\Services\Agentes\AgentePlanificadorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CursoConsolidadoApiController extends Controller
{
    public function consolidado(
        Request $request,
        Curso $curso,
        CentralizadorService $centralizadorService
    ): JsonResponse {
        $periodoId = $request->filled('periodo_id') ? $request->integer('periodo_id') : null;

        return response()->json([
            'ok' => true,
            'motor_calculo' => 'determinista',
            'data' => $centralizadorService->generarCentralizador($curso, $periodoId),
        ]);
    }

    public function asistenciaMensual(
        Request $request,
        Curso $curso,
        AsistenciaCalculatorService $asistenciaService
    ): JsonResponse {
        $anio = (int) $request->integer('anio', (int) now()->year);
        $mes = max(1, min(12, (int) $request->integer('mes', (int) now()->month)));

        return response()->json([
            'ok' => true,
            'data' => $asistenciaService->calcularMensual($curso, $anio, $mes),
        ]);
    }

    public function notasMateria(
        Request $request,
        Curso $curso,
        Materia $materia,
        CalificacionCalculatorService $calificacionService
    ): JsonResponse {
        abort_unless($materia->curso_id === $curso->id, 404);
        $periodoId = $request->filled('periodo_id') ? $request->integer('periodo_id') : null;

        return response()->json([
            'ok' => true,
            'data' => $calificacionService->calcularPromedioMateria($curso, $materia, $periodoId),
        ]);
    }

    public function agenteAnalista(
        Request $request,
        Curso $curso,
        AgenteAnalistaService $analistaService
    ): JsonResponse {
        $periodoId = $request->filled('periodo_id') ? $request->integer('periodo_id') : null;

        return response()->json([
            'ok' => true,
            'data' => $analistaService->prepararContexto($curso, $periodoId),
        ]);
    }

    public function agentePlanificador(
        Request $request,
        Curso $curso,
        AgentePlanificadorService $planificadorService
    ): JsonResponse {
        $materiaId = $request->filled('materia_id') ? $request->integer('materia_id') : null;
        $periodoId = $request->filled('periodo_id') ? $request->integer('periodo_id') : null;

        return response()->json([
            'ok' => true,
            'data' => $planificadorService->prepararContexto($curso, $materiaId, $periodoId),
        ]);
    }

    public function agenteDidactico(
        Request $request,
        Curso $curso,
        AgenteDidacticoService $didacticoService
    ): JsonResponse {
        $materiaId = $request->filled('materia_id') ? $request->integer('materia_id') : null;
        $periodoId = $request->filled('periodo_id') ? $request->integer('periodo_id') : null;

        return response()->json([
            'ok' => true,
            'data' => $didacticoService->prepararContexto($curso, $materiaId, $periodoId),
        ]);
    }
}
