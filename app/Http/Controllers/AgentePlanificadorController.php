<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use App\Models\Planificacion;
use App\Services\Agentes\AgentePlanificadorService;
use App\Services\Agentes\PdcDocxGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AgentePlanificadorController extends Controller
{
    public function index(Request $request): View
    {
        $planificaciones = Planificacion::query()
            ->with('curso')
            ->latest()
            ->get();

        $seleccionada = $request->filled('ver')
            ? $planificaciones->firstWhere('id', $request->integer('ver'))
            : $planificaciones->first();

        $cursos = Curso::query()->where('activo', true)->ordenado()->get();

        return view('agentes.planificador', [
            'planificaciones' => $planificaciones,
            'seleccionada' => $seleccionada,
            'cursos' => $cursos,
            'aniosEscolaridad' => Curso::ANIOS_ESCOLARIDAD,
        ]);
    }

    public function generar(Request $request, AgentePlanificadorService $planificadorService): RedirectResponse
    {
        $data = $request->validate([
            'curso_id' => ['nullable', 'integer', 'exists:cursos,id'],
            'numero_pdc' => ['nullable', 'string', 'max:20'],
            'especialidad' => ['required', 'string', 'max:150'],
            'anio_escolaridad' => ['required', 'string', 'max:80'],
            'trimestre' => ['nullable', 'string', 'max:80'],
            'fecha' => ['required', 'string', 'max:80'],
            'contenidos' => ['required', 'string', 'max:4000'],
        ], [
            'especialidad.required' => 'La especialidad o área es obligatoria.',
            'anio_escolaridad.required' => 'El año de escolaridad es obligatorio.',
            'fecha.required' => 'La fecha de planificación es obligatoria.',
            'contenidos.required' => 'Ingresa al menos un contenido para generar el PDC.',
        ]);

        $config = ConfiguracionInstitucional::actual();
        $payload = $planificadorService->generarPdc($data, $config);

        $planificacion = Planificacion::create([
            'curso_id' => $data['curso_id'] ?? null,
            'user_id' => Auth::id(),
            'numero_pdc' => $payload['numero_pdc'],
            'especialidad' => $data['especialidad'],
            'anio_escolaridad' => $data['anio_escolaridad'],
            'trimestre' => $data['trimestre'] ?? null,
            'fecha' => $data['fecha'],
            'contenidos' => $data['contenidos'],
            'payload_json' => $payload,
        ]);

        return redirect()
            ->route('agentes.planificador.index', ['ver' => $planificacion->id])
            ->with('status', "Plan de Desarrollo Curricular (PDC Nº {$planificacion->numero_pdc}) generado. Ya puedes descargarlo en Word (.docx).");
    }

    public function descargarDocx(Planificacion $planificacion, PdcDocxGeneratorService $docxService): Response
    {
        $binary = $docxService->generarBinario($planificacion->payload_json);

        $slugEsp = Str::slug($planificacion->especialidad, '_');
        $slugAnio = Str::slug($planificacion->anio_escolaridad, '_');
        $filename = "PDC_{$planificacion->numero_pdc}_{$slugEsp}_{$slugAnio}.docx";

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => strlen($binary),
        ]);
    }

    public function destroy(Planificacion $planificacion): RedirectResponse
    {
        $planificacion->delete();

        return redirect()
            ->route('agentes.planificador.index')
            ->with('status', 'Planificación eliminada del historial.');
    }
}
