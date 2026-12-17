<?php

namespace App\Http\Controllers;

use App\Models\Calificacion;
use App\Models\Curso;
use App\Models\Evaluacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CursoNotasController extends Controller
{
    public function storeEvaluacion(Request $request, Curso $curso): RedirectResponse
    {
        $criterioReq = $request->input('criterio', 'saber');
        $pesoCriterio = (int) (Evaluacion::CRITERIOS_PESO[$criterioReq] ?? 45);

        $data = $request->validate([
            'materia_id' => [
                'required',
                'integer',
                Rule::exists('materias', 'id')->where('curso_id', $curso->id),
            ],
            'periodo_id' => [
                'required',
                'integer',
                Rule::exists('periodos', 'id')->where('curso_id', $curso->id),
            ],
            'titulo' => ['required', 'string', 'max:150'],
            'criterio' => ['required', Rule::in(array_keys(Evaluacion::CRITERIOS))],
            'fecha' => ['nullable', 'date'],
            'puntaje_maximo' => ['nullable', 'integer', 'min:1', "max:{$pesoCriterio}"],
        ], [
            'titulo.required' => 'Debes escribir el nombre de la actividad.',
            'puntaje_maximo.integer' => 'El puntaje máximo debe ser un número entero.',
            'puntaje_maximo.min' => 'El puntaje máximo debe ser al menos 1.',
            'puntaje_maximo.max' => "El puntaje máximo para este criterio no puede exceder {$pesoCriterio} puntos.",
        ]);

        $puntajeMax = ! empty($data['puntaje_maximo'])
            ? min($pesoCriterio, (int) $data['puntaje_maximo'])
            : $pesoCriterio;

        $siguienteOrden = (int) (Evaluacion::query()
            ->where('curso_id', $curso->id)
            ->where('materia_id', $data['materia_id'])
            ->where('periodo_id', $data['periodo_id'])
            ->max('orden') ?? 0) + 1;

        Evaluacion::create([
            'curso_id' => $curso->id,
            'materia_id' => $data['materia_id'],
            'periodo_id' => $data['periodo_id'],
            'titulo' => trim($data['titulo']),
            'criterio' => $data['criterio'],
            'fecha' => $data['fecha'] ?? null,
            'puntaje_maximo' => $puntajeMax,
            'peso_porcentual' => $pesoCriterio,
            'orden' => $siguienteOrden,
        ]);

        return redirect()
            ->route('cursos.notas', [
                'curso' => $curso,
                'materia_id' => $data['materia_id'],
                'periodo_id' => $data['periodo_id'],
            ])
            ->with('status', "Actividad \"{$data['titulo']}\" agregada en " . strtoupper($data['criterio']) . " (1 a {$puntajeMax} pts).");
    }

    public function destroyEvaluacion(Curso $curso, Evaluacion $evaluacion): RedirectResponse
    {
        abort_unless($evaluacion->curso_id === $curso->id, 404);

        $materiaId = $evaluacion->materia_id;
        $periodoId = $evaluacion->periodo_id;
        $titulo = $evaluacion->titulo;
        $evaluacion->delete();

        return redirect()
            ->route('cursos.notas', [
                'curso' => $curso,
                'materia_id' => $materiaId,
                'periodo_id' => $periodoId,
            ])
            ->with('status', "Actividad \"{$titulo}\" eliminada.");
    }

    public function guardarLote(Request $request, Curso $curso): RedirectResponse
    {
        $data = $request->validate([
            'materia_id' => [
                'required',
                'integer',
                Rule::exists('materias', 'id')->where('curso_id', $curso->id),
            ],
            'periodo_id' => [
                'required',
                'integer',
                Rule::exists('periodos', 'id')->where('curso_id', $curso->id),
            ],
            'notas' => ['nullable', 'array'],
            'notas.*' => ['array'],
        ]);

        $estudiantesValidos = $curso->estudiantes()
            ->where('estado', 'activo')
            ->get()
            ->keyBy('id');

        $evaluacionesValidas = Evaluacion::query()
            ->where('curso_id', $curso->id)
            ->where('materia_id', $data['materia_id'])
            ->where('periodo_id', $data['periodo_id'])
            ->get()
            ->keyBy('id');

        // Validación estricta: SOLO enteros, SIN 0, SIN decimales y SIN exceder el tope (10/45/40/5)
        $erroresLimite = [];
        foreach ($data['notas'] ?? [] as $estudianteId => $evals) {
            if (! $estudiantesValidos->has((int) $estudianteId)) {
                continue;
            }
            $est = $estudiantesValidos->get((int) $estudianteId);

            foreach ($evals as $evaluacionId => $valor) {
                if ($valor === null || $valor === '') {
                    continue;
                }
                $evaluacion = $evaluacionesValidas->get((int) $evaluacionId);
                if (! $evaluacion) {
                    continue;
                }

                $rawStr = trim((string) $valor);
                if (! preg_match('/^\d+$/', $rawStr)) {
                    $erroresLimite["notas.{$estudianteId}.{$evaluacionId}"] =
                        "La nota de {$est->nombre_completo} en \"{$evaluacion->titulo}\" debe ser un número entero sin decimales.";
                    continue;
                }

                $intValor = (int) $rawStr;
                $capCriterio = (int) (Evaluacion::CRITERIOS_PESO[$evaluacion->criterio] ?? (int) $evaluacion->puntaje_maximo);
                $maxPermitido = min((int) $evaluacion->puntaje_maximo, $capCriterio);

                if ($intValor < 1 || $intValor > $maxPermitido) {
                    $erroresLimite["notas.{$estudianteId}.{$evaluacionId}"] =
                        "La nota de {$est->nombre_completo} en \"{$evaluacion->titulo}\" ({$intValor}) debe estar entre 1 y {$maxPermitido} puntos (no se acepta 0 ni exceder el límite).";
                }
            }
        }

        if (! empty($erroresLimite)) {
            throw ValidationException::withMessages($erroresLimite);
        }

        $userId = Auth::id();

        DB::transaction(function () use ($data, $estudiantesValidos, $evaluacionesValidas, $userId) {
            foreach ($data['notas'] ?? [] as $estudianteId => $evals) {
                if (! $estudiantesValidos->has((int) $estudianteId)) {
                    continue;
                }

                foreach ($evals as $evaluacionId => $valor) {
                    $evaluacion = $evaluacionesValidas->get((int) $evaluacionId);
                    if (! $evaluacion) {
                        continue;
                    }

                    if ($valor === null || $valor === '') {
                        Calificacion::query()
                            ->where('evaluacion_id', $evaluacion->id)
                            ->where('estudiante_id', (int) $estudianteId)
                            ->delete();
                        continue;
                    }

                    $notaEntera = (int) trim((string) $valor);

                    $existente = Calificacion::query()
                        ->where('evaluacion_id', $evaluacion->id)
                        ->where('estudiante_id', (int) $estudianteId)
                        ->first();

                    if ($existente) {
                        $existente->update([
                            'nota' => $notaEntera,
                            'registrado_por' => $userId,
                        ]);
                    } else {
                        Calificacion::create([
                            'evaluacion_id' => $evaluacion->id,
                            'estudiante_id' => (int) $estudianteId,
                            'nota' => $notaEntera,
                            'registrado_por' => $userId,
                        ]);
                    }
                }
            }
        });

        return redirect()
            ->route('cursos.notas', [
                'curso' => $curso,
                'materia_id' => $data['materia_id'],
                'periodo_id' => $data['periodo_id'],
            ])
            ->with('status', 'Calificaciones actualizadas correctamente sin duplicados.');
    }
}
