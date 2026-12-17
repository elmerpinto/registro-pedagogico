<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use App\Services\Academico\AsistenciaCalculatorService;
use App\Services\Academico\CalificacionCalculatorService;
use App\Services\Academico\CentralizadorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CursoReportePdfController extends Controller
{
    public function asistenciaPdf(
        Request $request,
        Curso $curso,
        AsistenciaCalculatorService $asistenciaService
    ): Response {
        $anio = (int) $request->integer('anio', (int) now()->year);
        $mes = max(1, min(12, (int) $request->integer('mes', (int) now()->month)));

        $matriz = $asistenciaService->calcularMensual($curso, $anio, $mes);
        $config = ConfiguracionInstitucional::actual();

        $pdf = Pdf::loadView('pdf.asistencia', [
            'curso' => $curso,
            'matriz' => $matriz,
            'anio' => $anio,
            'mes' => $mes,
            'config' => $config,
        ])->setPaper('letter', 'landscape');

        return $pdf->download("Asistencia_{$curso->codigo}_{$matriz['mes_nombre']}_{$anio}.pdf");
    }

    public function notasPdf(
        Request $request,
        Curso $curso,
        CalificacionCalculatorService $calificacionService
    ): Response {
        $materias = $curso->materias()->where('activa', true)->orderBy('orden')->get();
        $periodos = $curso->periodos()->orderBy('orden')->get();

        $materia = $materias->firstWhere('id', $request->integer('materia_id')) ?? $materias->firstOrFail();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->firstOrFail();

        $planilla = $calificacionService->calcularPromedioMateria($curso, $materia, $periodo->id);
        $config = ConfiguracionInstitucional::actual();

        $pdf = Pdf::loadView('pdf.notas', [
            'curso' => $curso,
            'materia' => $materia,
            'periodo' => $periodo,
            'planilla' => $planilla,
            'config' => $config,
        ])->setPaper('letter', 'landscape');

        return $pdf->download("Calificaciones_{$curso->codigo}_{$periodo->codigo}.pdf");
    }

    public function centralizadorPdf(
        Request $request,
        Curso $curso,
        CentralizadorService $centralizadorService
    ): Response {
        $materia = $curso->materias()->where('activa', true)->orderBy('orden')->first();
        $config = ConfiguracionInstitucional::actual();

        $centralizadorTrimestral = $centralizadorService->generarCentralizadorTrimestral($curso, $materia);
        $pdf = Pdf::loadView('pdf.centralizador-trimestral', [
            'curso' => $curso,
            'materia' => $materia,
            'centralizadorTrimestral' => $centralizadorTrimestral,
            'config' => $config,
        ])->setPaper('letter', 'landscape');

        return $pdf->download("Centralizador_Anual_{$curso->codigo}.pdf");
    }
}
