<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Curso;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CursoAsistenciaController extends Controller
{
    public function guardarLote(Request $request, Curso $curso): RedirectResponse
    {
        $estadosValidos = array_keys(Asistencia::ESTADOS);

        $data = $request->validate([
            'anio' => ['required', 'integer', 'min:2020', 'max:2099'],
            'mes' => ['required', 'integer', 'min:1', 'max:12'],
            'periodo_id' => ['nullable', 'integer', 'exists:periodos,id'],
            'registros' => ['nullable', 'array'],
            'registros.*' => ['array'],
            'registros.*.*' => ['nullable', Rule::in(array_merge($estadosValidos, ['']))],
            'fecha_rapida' => ['nullable', 'date'],
            'estado_rapido' => ['nullable', Rule::in($estadosValidos)],
        ]);

        $estudiantesValidos = $curso->estudiantes()
            ->where('estado', 'activo')
            ->pluck('id')
            ->flip();

        $userId = Auth::id();
        $periodoId = $data['periodo_id'] ?? null;

        DB::transaction(function () use ($data, $curso, $estudiantesValidos, $userId, $periodoId) {
            if (! empty($data['fecha_rapida']) && ! empty($data['estado_rapido'])) {
                $fechaStr = Carbon::parse($data['fecha_rapida'])->toDateString();
                foreach ($estudiantesValidos->keys() as $estudianteId) {
                    $this->upsertAsistencia($curso->id, (int) $estudianteId, $fechaStr, $data['estado_rapido'], $periodoId, $userId);
                }

                return;
            }

            foreach ($data['registros'] ?? [] as $estudianteId => $fechas) {
                if (! $estudiantesValidos->has((int) $estudianteId)) {
                    continue;
                }

                foreach ($fechas as $fecha => $estado) {
                    $fechaStr = Carbon::parse((string) $fecha)->toDateString();

                    if ($estado === null || $estado === '') {
                        Asistencia::query()
                            ->where('curso_id', $curso->id)
                            ->where('estudiante_id', (int) $estudianteId)
                            ->whereDate('fecha', $fechaStr)
                            ->delete();
                        continue;
                    }

                    $this->upsertAsistencia($curso->id, (int) $estudianteId, $fechaStr, $estado, $periodoId, $userId);
                }
            }
        });

        return redirect()
            ->route('cursos.asistencia', [
                'curso' => $curso,
                'anio' => $data['anio'],
                'mes' => $data['mes'],
            ])
            ->with('status', 'Asistencia mensual actualizada correctamente sin duplicados.');
    }

    private function upsertAsistencia(
        int $cursoId,
        int $estudianteId,
        string $fechaStr,
        string $estado,
        ?int $periodoId,
        ?int $userId
    ): void {
        $existente = Asistencia::query()
            ->where('curso_id', $cursoId)
            ->where('estudiante_id', $estudianteId)
            ->whereDate('fecha', $fechaStr)
            ->first();

        if ($existente) {
            $existente->update([
                'fecha' => $fechaStr,
                'periodo_id' => $periodoId,
                'estado' => $estado,
                'registrado_por' => $userId,
            ]);

            return;
        }

        Asistencia::create([
            'curso_id' => $cursoId,
            'estudiante_id' => $estudianteId,
            'fecha' => $fechaStr,
            'periodo_id' => $periodoId,
            'estado' => $estado,
            'registrado_por' => $userId,
        ]);
    }
}
