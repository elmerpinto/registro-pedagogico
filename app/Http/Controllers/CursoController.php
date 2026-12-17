<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\Periodo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CursoController extends Controller
{
    public function index(): View
    {
        $cursos = Curso::query()
            ->with('tutor')
            ->withCount([
                'estudiantes as estudiantes_activos_count' => fn ($q) => $q->where('estado', 'activo'),
                'materias as materias_activas_count' => fn ($q) => $q->where('activa', true),
                'periodos',
            ])
            ->ordenado()
            ->get();

        return view('cursos.index', [
            'cursos' => $cursos,
            'aniosEscolaridad' => Curso::ANIOS_ESCOLARIDAD,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'anio_escolaridad' => ['required', 'integer', 'min:1', 'max:6'],
            'paralelo' => ['required', 'string', 'max:15'],
            'gestion' => ['required', 'integer', 'min:2020', 'max:2099'],
            'codigo' => ['nullable', 'string', 'max:30', 'unique:cursos,codigo'],
            'nivel' => ['nullable', 'string', 'max:100'],
            'turno' => ['nullable', 'string', 'max:30'],
            'nota_aprobacion' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'umbral_asistencia_minima' => ['nullable', 'numeric', 'min:1', 'max:100'],
        ]);

        $anioEsc = (int) $data['anio_escolaridad'];
        $paralelo = strtoupper(trim($data['paralelo']));
        $gestion = (int) $data['gestion'];
        $nombreCurso = Curso::ANIOS_ESCOLARIDAD[$anioEsc] ?? "{$anioEsc}° de Secundaria";

        $codigo = ! empty($data['codigo'])
            ? strtoupper(trim($data['codigo']))
            : $this->generarCodigoUnico($anioEsc, $paralelo, $gestion);

        $config = ConfiguracionInstitucional::actual();

        $curso = DB::transaction(function () use ($data, $anioEsc, $paralelo, $gestion, $nombreCurso, $codigo, $config) {
            $curso = Curso::create([
                'codigo' => $codigo,
                'anio_escolaridad' => $anioEsc,
                'nombre' => $nombreCurso,
                'paralelo' => $paralelo,
                'nivel' => $data['nivel'] ?? 'Educación Secundaria Comunitaria Productiva',
                'gestion' => $gestion,
                'turno' => $data['turno'] ?? 'Mañana',
                'docente_tutor_id' => Auth::id(),
                'nota_aprobacion' => $data['nota_aprobacion'] ?? 51.00,
                'nota_maxima' => 100.00,
                'umbral_asistencia_minima' => $data['umbral_asistencia_minima'] ?? 80.00,
                'activo' => true,
            ]);

            $periodosDefecto = [
                ['codigo' => 'T1', 'nombre' => 'Primer Trimestre', 'orden' => 1, 'peso_porcentual' => 33.33, 'fecha_inicio' => "{$gestion}-02-01", 'fecha_fin' => "{$gestion}-05-10"],
                ['codigo' => 'T2', 'nombre' => 'Segundo Trimestre', 'orden' => 2, 'peso_porcentual' => 33.33, 'fecha_inicio' => "{$gestion}-05-11", 'fecha_fin' => "{$gestion}-08-20"],
                ['codigo' => 'T3', 'nombre' => 'Tercer Trimestre', 'orden' => 3, 'peso_porcentual' => 33.34, 'fecha_inicio' => "{$gestion}-08-21", 'fecha_fin' => "{$gestion}-11-30"],
            ];

            foreach ($periodosDefecto as $p) {
                Periodo::create([
                    'curso_id' => $curso->id,
                    ...$p,
                    'activo' => true,
                ]);
            }

            // En Secundaria, cada curso pertenece al área/especialidad del docente
            $nombreMateria = trim((string) ($config->especialidad ?: 'Área Curricular'));
            $codigoMat = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($nombreMateria)), 0, 6) ?: 'AREA');

            Materia::create([
                'curso_id' => $curso->id,
                'codigo' => $codigoMat,
                'nombre' => $nombreMateria,
                'docente_id' => Auth::id(),
                'docente_nombre' => $config->nombre_docente,
                'horas_semanales' => 4,
                'orden' => 1,
                'activa' => true,
            ]);

            return $curso;
        });

        return redirect()
            ->route('cursos.nomina', $curso)
            ->with('status', "Curso {$curso->nombre_completo} ({$curso->gestion}) creado para el área de {$config->especialidad}.");
    }

    public function show(Curso $curso): RedirectResponse
    {
        return redirect()->route('cursos.nomina', $curso);
    }

    public function destroy(Curso $curso): RedirectResponse
    {
        $nombre = $curso->nombre_completo;
        $curso->delete();

        return redirect()
            ->route('cursos.index')
            ->with('status', "Curso {$nombre} eliminado correctamente junto con sus registros.");
    }

    private function generarCodigoUnico(int $anioEsc, string $paralelo, int $gestion): string
    {
        $base = "{$anioEsc}SEC-{$paralelo}-{$gestion}";
        $codigo = $base;
        $seq = 2;
        while (Curso::query()->where('codigo', $codigo)->exists()) {
            $codigo = "{$base}-{$seq}";
            $seq++;
        }

        return $codigo;
    }
}
