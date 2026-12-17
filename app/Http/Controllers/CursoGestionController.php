<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Periodo;
use App\Services\Academico\CalificacionCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CursoGestionController extends Controller
{
    public function storeEstudiante(Request $request, Curso $curso): RedirectResponse
    {
        $data = $request->validate([
            'apellidos' => ['required', 'string', 'max:120'],
            'nombres' => ['required', 'string', 'max:120'],
            'codigo_rude' => ['nullable', 'string', 'max:30'],
            'documento_identidad' => ['nullable', 'string', 'max:30'],
            'genero' => ['nullable', Rule::in(['M', 'F', 'O', ''])],
            'telefono_apoderado' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ], [
            'apellidos.required' => 'Los apellidos del estudiante son obligatorios.',
            'nombres.required' => 'Los nombres del estudiante son obligatorios.',
        ]);

        $apellidos = trim($data['apellidos']);
        $nombres = trim($data['nombres']);
        $nombreCompleto = "{$apellidos} {$nombres}";

        DB::transaction(function () use ($curso, $apellidos, $nombres, $nombreCompleto, $data) {
            Estudiante::create([
                'curso_id' => $curso->id,
                'numero_lista' => 999,
                'apellidos' => $apellidos,
                'nombres' => $nombres,
                'nombre_completo' => $nombreCompleto,
                'codigo_rude' => ! empty($data['codigo_rude']) ? trim($data['codigo_rude']) : null,
                'documento_identidad' => ! empty($data['documento_identidad']) ? trim($data['documento_identidad']) : null,
                'genero' => ! empty($data['genero']) ? $data['genero'] : null,
                'telefono_apoderado' => ! empty($data['telefono_apoderado']) ? trim($data['telefono_apoderado']) : null,
                'direccion' => ! empty($data['direccion']) ? trim($data['direccion']) : null,
                'estado' => 'activo',
            ]);

            $curso->reordenarListaEstudiantes();
        });

        return redirect()
            ->route('cursos.nomina', $curso)
            ->with('status', "Estudiante \"{$nombreCompleto}\" registrado y ordenado alfabéticamente por apellido.");
    }

    public function updateEstudiante(Request $request, Curso $curso, Estudiante $estudiante): RedirectResponse
    {
        abort_unless($estudiante->curso_id === $curso->id, 404);

        $data = $request->validate([
            'apellidos' => ['required', 'string', 'max:120'],
            'nombres' => ['required', 'string', 'max:120'],
            'codigo_rude' => ['nullable', 'string', 'max:30'],
            'documento_identidad' => ['nullable', 'string', 'max:30'],
            'genero' => ['nullable', Rule::in(['M', 'F', 'O', ''])],
            'telefono_apoderado' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ], [
            'apellidos.required' => 'Los apellidos del estudiante son obligatorios.',
            'nombres.required' => 'Los nombres del estudiante son obligatorios.',
        ]);

        $apellidos = trim($data['apellidos']);
        $nombres = trim($data['nombres']);
        $nombreCompleto = "{$apellidos} {$nombres}";

        DB::transaction(function () use ($curso, $estudiante, $apellidos, $nombres, $nombreCompleto, $data) {
            $estudiante->update([
                'apellidos' => $apellidos,
                'nombres' => $nombres,
                'nombre_completo' => $nombreCompleto,
                'codigo_rude' => ! empty($data['codigo_rude']) ? trim($data['codigo_rude']) : null,
                'documento_identidad' => ! empty($data['documento_identidad']) ? trim($data['documento_identidad']) : null,
                'genero' => ! empty($data['genero']) ? $data['genero'] : null,
                'telefono_apoderado' => ! empty($data['telefono_apoderado']) ? trim($data['telefono_apoderado']) : null,
                'direccion' => ! empty($data['direccion']) ? trim($data['direccion']) : null,
            ]);

            $curso->reordenarListaEstudiantes();
        });

        return redirect()
            ->route('cursos.nomina', $curso)
            ->with('status', "Datos de \"{$nombreCompleto}\" actualizados y lista reordenada alfabéticamente.");
    }

    public function destroyEstudiante(Curso $curso, Estudiante $estudiante): RedirectResponse
    {
        abort_unless($estudiante->curso_id === $curso->id, 404);

        DB::transaction(function () use ($curso, $estudiante) {
            $estudiante->delete();
            $curso->reordenarListaEstudiantes();
        });

        return redirect()
            ->route('cursos.nomina', $curso)
            ->with('status', 'Estudiante retirado y lista reordenada alfabéticamente.');
    }

    public function storeMateria(
        Request $request,
        Curso $curso,
        CalificacionCalculatorService $calificacionService
    ): RedirectResponse {
        $data = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:20',
                Rule::unique('materias', 'codigo')->where('curso_id', $curso->id),
            ],
            'nombre' => ['required', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:100'],
            'docente_nombre' => ['nullable', 'string', 'max:120'],
            'horas_semanales' => ['required', 'integer', 'min:1', 'max:40'],
        ]);

        $siguienteOrden = (int) ($curso->materias()->max('orden') ?? 0) + 1;
        $config = ConfiguracionInstitucional::actual();

        DB::transaction(function () use ($data, $curso, $siguienteOrden, $config, $calificacionService) {
            $materia = Materia::create([
                ...$data,
                'codigo' => strtoupper(trim($data['codigo'])),
                'docente_nombre' => ! empty($data['docente_nombre']) ? $data['docente_nombre'] : $config->nombre_docente,
                'curso_id' => $curso->id,
                'orden' => $siguienteOrden,
                'activa' => true,
            ]);

            foreach ($curso->periodos()->get() as $periodo) {
                $calificacionService->asegurarEvaluacionesOficiales($curso, $materia, $periodo);
            }
        });

        return redirect()
            ->route('cursos.nomina', $curso)
            ->with('status', "Materia {$data['nombre']} habilitada con los 3 trimestres y criterios 10/45/40/5.");
    }

    public function storePeriodo(
        Request $request,
        Curso $curso,
        CalificacionCalculatorService $calificacionService
    ): RedirectResponse {
        $data = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:20',
                Rule::unique('periodos', 'codigo')->where('curso_id', $curso->id),
            ],
            'nombre' => ['required', 'string', 'max:80'],
            'peso_porcentual' => ['required', 'numeric', 'min:1', 'max:100'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ]);

        $siguienteOrden = (int) ($curso->periodos()->max('orden') ?? 0) + 1;

        DB::transaction(function () use ($data, $curso, $siguienteOrden, $calificacionService) {
            $periodo = Periodo::create([
                ...$data,
                'curso_id' => $curso->id,
                'orden' => $siguienteOrden,
                'activo' => true,
            ]);

            foreach ($curso->materias()->get() as $materia) {
                $calificacionService->asegurarEvaluacionesOficiales($curso, $materia, $periodo);
            }
        });

        return redirect()
            ->route('cursos.nomina', $curso)
            ->with('status', "Periodo {$data['nombre']} agregado correctamente.");
    }
}
