<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use App\Models\Evaluacion;
use App\Models\Materia;
use App\Models\Planificacion;
use App\Services\Academico\AsistenciaCalculatorService;
use App\Services\Academico\CalificacionCalculatorService;
use App\Services\Academico\CentralizadorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CursoHojaController extends Controller
{
    public function nomina(Curso $curso): View
    {
        $curso->load([
            'tutor',
            'periodos',
            'materias.docente',
            'estudiantes',
        ]);

        return view('cursos.hojas.nomina', [
            'curso' => $curso,
            'activeTab' => 'nomina',
        ]);
    }

    public function asistencia(
        Request $request,
        Curso $curso,
        AsistenciaCalculatorService $asistenciaService
    ): View {
        $anio = (int) $request->integer('anio', (int) now()->year);
        $mes = max(1, min(12, (int) $request->integer('mes', (int) now()->month)));

        $matriz = $asistenciaService->calcularMensual($curso, $anio, $mes);
        $periodos = $curso->periodos()->get();

        return view('cursos.hojas.asistencia', [
            'curso' => $curso,
            'activeTab' => 'asistencia',
            'matriz' => $matriz,
            'anio' => $anio,
            'mes' => $mes,
            'periodos' => $periodos,
        ]);
    }

    public function notas(
        Request $request,
        Curso $curso,
        CalificacionCalculatorService $calificacionService
    ): View {
        $materiaPrincipal = $this->obtenerMateriaPrincipal($curso);
        $periodos = $curso->periodos()->orderBy('orden')->get();

        $periodoId = $request->filled('periodo_id')
            ? $request->integer('periodo_id')
            : ($periodos->first()?->id);

        $periodoSeleccionado = $periodos->firstWhere('id', $periodoId) ?? $periodos->first();

        $planilla = ($materiaPrincipal && $periodoSeleccionado)
            ? $calificacionService->calcularPromedioMateria($curso, $materiaPrincipal, $periodoSeleccionado->id)
            : null;

        return view('cursos.hojas.notas', [
            'curso' => $curso,
            'activeTab' => 'notas',
            'periodos' => $periodos,
            'materiaSeleccionada' => $materiaPrincipal,
            'periodoSeleccionado' => $periodoSeleccionado,
            'criterios' => Evaluacion::CRITERIOS,
            'criteriosPeso' => Evaluacion::CRITERIOS_PESO,
            'planilla' => $planilla,
        ]);
    }

    public function centralizador(
        Request $request,
        Curso $curso,
        CentralizadorService $centralizadorService
    ): View {
        $materiaPrincipal = $this->obtenerMateriaPrincipal($curso);
        $centralizadorTrimestral = $centralizadorService->generarCentralizadorTrimestral($curso, $materiaPrincipal);
        $centralizador = $centralizadorService->generarCentralizador($curso);

        return view('cursos.hojas.centralizador', [
            'curso' => $curso,
            'activeTab' => 'centralizador',
            'materiaSeleccionada' => $materiaPrincipal,
            'centralizador' => $centralizador,
            'centralizadorTrimestral' => $centralizadorTrimestral,
        ]);
    }

    public function agentesIa(Curso $curso): View
    {
        $planificaciones = Planificacion::query()
            ->where(function ($q) use ($curso) {
                $q->where('curso_id', $curso->id)->orWhereNull('curso_id');
            })
            ->latest()
            ->get();

        return view('cursos.hojas.agentes-ia', [
            'curso' => $curso,
            'activeTab' => 'agentes',
            'planificaciones' => $planificaciones,
        ]);
    }

    private function obtenerMateriaPrincipal(Curso $curso): Materia
    {
        $materia = $curso->materias()->where('activa', true)->orderBy('orden')->first();
        if ($materia) {
            return $materia;
        }

        $config = ConfiguracionInstitucional::actual();
        $nombre = trim((string) ($config->especialidad ?: 'Área Curricular'));
        $codigo = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($nombre)), 0, 6) ?: 'AREA');

        return Materia::create([
            'curso_id' => $curso->id,
            'codigo' => $codigo,
            'nombre' => $nombre,
            'docente_id' => Auth::id(),
            'docente_nombre' => $config->nombre_docente,
            'horas_semanales' => 4,
            'orden' => 1,
            'activa' => true,
        ]);
    }
}
