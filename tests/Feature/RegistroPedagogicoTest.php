<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Calificacion;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Evaluacion;
use App\Models\Materia;
use App\Models\Periodo;
use App\Models\Planificacion;
use App\Models\User;
use App\Services\Academico\CalificacionCalculatorService;
use App\Services\Academico\CentralizadorService;
use Database\Seeders\AcademicoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistroPedagogicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_datos_unidad_educativa_y_hojas_limpias(): void
    {
        $this->seed(AcademicoSeeder::class);

        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/login', [
            'login' => 'docente',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->post(route('configuracion.update'), [
            'nombre_docente' => 'Lic. Elmer Antonio Pinto Pitiga',
            'especialidad' => 'Lengua Extranjera',
            'unidad_educativa' => 'U.E. Mariscal Sucre',
            'distrito_educativo' => 'Distrito Pailón',
            'director' => 'Lic. Elena Gutiérrez',
            'gestion_actual' => 2026,
        ])->assertRedirect();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Lic. Elmer Antonio Pinto Pitiga')
            ->assertSee('U.E. Mariscal Sucre');

        $curso = Curso::where('codigo', '6TO-SEC-A')->firstOrFail();

        $this->get(route('cursos.nomina', $curso))
            ->assertOk()
            ->assertSee('Orden Alfabético por Apellido')
            ->assertDontSee('Agregar Materia')
            ->assertDontSee('Agregar Periodo Adicional');

        $this->get(route('cursos.asistencia', $curso))->assertOk()->assertSee('Descargar PDF (Carta)');
        $this->get(route('cursos.notas', $curso))->assertOk()->assertSee('EVALUACION DEL MAESTRO (95 PUNTOS)');
        $this->get(route('cursos.centralizador', $curso))
            ->assertOk()
            ->assertSee('Centralizador Anual por Trimestres')
            ->assertDontSee('Materia para Centralizador Anual');
        $this->get(route('cursos.agentes', $curso))
            ->assertOk()
            ->assertSee('Agente Planificador Curricular (PDC)')
            ->assertDontSee('Abrir Endpoint JSON');
    }

    public function test_asistencia_se_actualiza_sin_duplicar_y_sin_unique_violation(): void
    {
        $this->seed(AcademicoSeeder::class);
        $docente = User::where('username', 'docente')->firstOrFail();
        $this->actingAs($docente);

        $curso = Curso::where('codigo', '6TO-SEC-A')->firstOrFail();
        $estudiante = $curso->estudiantes()->firstOrFail();
        $fecha = now()->format('Y-m-01');
        $anio = (int) now()->year;
        $mes = (int) now()->month;

        // Guardar 1ra vez
        $this->post(route('cursos.asistencia.guardar', $curso), [
            'anio' => $anio,
            'mes' => $mes,
            'registros' => [
                $estudiante->id => [$fecha => 'presente'],
            ],
        ])->assertRedirect();

        // Volver a editar el MISMO día múltiples veces (causaba UniqueConstraintViolationException en SQLite)
        $this->post(route('cursos.asistencia.guardar', $curso), [
            'anio' => $anio,
            'mes' => $mes,
            'registros' => [
                $estudiante->id => [$fecha => 'falta'],
            ],
        ])->assertRedirect();

        $this->post(route('cursos.asistencia.guardar', $curso), [
            'anio' => $anio,
            'mes' => $mes,
            'fecha_rapida' => $fecha,
            'estado_rapido' => 'licencia',
        ])->assertRedirect();

        $registros = Asistencia::query()
            ->where('curso_id', $curso->id)
            ->where('estudiante_id', $estudiante->id)
            ->whereDate('fecha', $fecha)
            ->get();

        $this->assertCount(1, $registros);
        $this->assertSame('licencia', $registros->first()->estado);
    }

    public function test_crear_curso_no_crea_actividades_vacias_y_valida_enteros_sin_cero(): void
    {
        $this->seed(AcademicoSeeder::class);
        $docente = User::where('username', 'docente')->firstOrFail();
        $this->actingAs($docente);

        $this->post(route('cursos.store'), [
            'anio_escolaridad' => 2,
            'paralelo' => 'A',
            'gestion' => (int) now()->year,
            'turno' => 'Mañana',
        ])->assertRedirect();

        $curso2A = Curso::where('anio_escolaridad', 2)->where('paralelo', 'A')->firstOrFail();
        $this->assertCount(3, $curso2A->periodos);
        $this->assertCount(1, $curso2A->materias);
        $this->assertCount(0, $curso2A->evaluaciones);

        // Registrar estudiante
        $this->post(route('cursos.estudiantes.store', $curso2A), [
            'apellidos' => 'Avi Frey',
            'nombres' => 'Maylen Stheysi',
        ])->assertRedirect();

        $est = $curso2A->estudiantes()->firstOrFail();
        $materia = $curso2A->materias()->firstOrFail();
        $periodo = $curso2A->periodos()->firstOrFail();

        // Agregar actividad explícita en SABER (1..45)
        $this->post(route('cursos.evaluaciones.store', $curso2A), [
            'materia_id' => $materia->id,
            'periodo_id' => $periodo->id,
            'titulo' => 'EXAMEN DE VERBOS',
            'criterio' => 'saber',
            'puntaje_maximo' => 45,
        ])->assertRedirect();

        $eval = $curso2A->evaluaciones()->firstOrFail();

        // Rechazar 0
        $this->post(route('cursos.notas.guardar', $curso2A), [
            'materia_id' => $materia->id,
            'periodo_id' => $periodo->id,
            'notas' => [$est->id => [$eval->id => '0']],
        ])->assertSessionHasErrors();

        // Rechazar decimales
        $this->post(route('cursos.notas.guardar', $curso2A), [
            'materia_id' => $materia->id,
            'periodo_id' => $periodo->id,
            'notas' => [$est->id => [$eval->id => '38.5']],
        ])->assertSessionHasErrors();

        // Rechazar exceso (>45)
        $this->post(route('cursos.notas.guardar', $curso2A), [
            'materia_id' => $materia->id,
            'periodo_id' => $periodo->id,
            'notas' => [$est->id => [$eval->id => '46']],
        ])->assertSessionHasErrors();

        // Aceptar entero válido y luego actualizar sin duplicar
        $this->post(route('cursos.notas.guardar', $curso2A), [
            'materia_id' => $materia->id,
            'periodo_id' => $periodo->id,
            'notas' => [$est->id => [$eval->id => '38']],
        ])->assertRedirect();

        $this->post(route('cursos.notas.guardar', $curso2A), [
            'materia_id' => $materia->id,
            'periodo_id' => $periodo->id,
            'notas' => [$est->id => [$eval->id => '42']],
        ])->assertRedirect();

        $cals = Calificacion::where('evaluacion_id', $eval->id)->where('estudiante_id', $est->id)->get();
        $this->assertCount(1, $cals);
        $this->assertSame(42.0, $cals->first()->nota);
    }

    public function test_formato_maestro_95_autoevaluacion_5_centralizador_trimestral(): void
    {
        $docente = User::factory()->create(['username' => 'prof1', 'role' => 'docente']);

        $curso = Curso::create([
            'codigo' => 'TEST-1A',
            'anio_escolaridad' => 1,
            'nombre' => '1° de Secundaria',
            'paralelo' => 'A',
            'nivel' => 'Secundaria',
            'gestion' => 2026,
            'turno' => 'Mañana',
            'docente_tutor_id' => $docente->id,
            'nota_aprobacion' => 51.00,
            'nota_maxima' => 100.00,
            'umbral_asistencia_minima' => 80.00,
            'activo' => true,
        ]);

        $t1 = Periodo::create(['curso_id' => $curso->id, 'codigo' => 'T1', 'nombre' => '1º Trimestre', 'orden' => 1, 'peso_porcentual' => 33.33, 'activo' => true]);
        $t2 = Periodo::create(['curso_id' => $curso->id, 'codigo' => 'T2', 'nombre' => '2º Trimestre', 'orden' => 2, 'peso_porcentual' => 33.33, 'activo' => true]);
        $mat1 = Materia::create(['curso_id' => $curso->id, 'codigo' => 'ING', 'nombre' => 'Inglés', 'orden' => 1, 'activa' => true]);

        $est = Estudiante::create([
            'curso_id' => $curso->id,
            'numero_lista' => 1,
            'apellidos' => 'Avi Frey',
            'nombres' => 'Maylen Stheysi',
            'nombre_completo' => 'Avi Frey Maylen Stheysi',
            'estado' => 'activo',
        ]);

        $eSer = Evaluacion::create(['curso_id' => $curso->id, 'materia_id' => $mat1->id, 'periodo_id' => $t1->id, 'titulo' => 'Responsabilidad', 'criterio' => 'ser', 'puntaje_maximo' => 10, 'peso_porcentual' => 10, 'orden' => 1]);
        $eSab1 = Evaluacion::create(['curso_id' => $curso->id, 'materia_id' => $mat1->id, 'periodo_id' => $t1->id, 'titulo' => 'EXAM', 'criterio' => 'saber', 'puntaje_maximo' => 45, 'peso_porcentual' => 45, 'orden' => 2]);
        $eSab2 = Evaluacion::create(['curso_id' => $curso->id, 'materia_id' => $mat1->id, 'periodo_id' => $t1->id, 'titulo' => 'EX. DIA', 'criterio' => 'saber', 'puntaje_maximo' => 45, 'peso_porcentual' => 45, 'orden' => 3]);
        $eSab3 = Evaluacion::create(['curso_id' => $curso->id, 'materia_id' => $mat1->id, 'periodo_id' => $t1->id, 'titulo' => 'LEARNING 1', 'criterio' => 'saber', 'puntaje_maximo' => 45, 'peso_porcentual' => 45, 'orden' => 4]);
        $eHac = Evaluacion::create(['curso_id' => $curso->id, 'materia_id' => $mat1->id, 'periodo_id' => $t1->id, 'titulo' => 'PRIM REV', 'criterio' => 'hacer', 'puntaje_maximo' => 40, 'peso_porcentual' => 40, 'orden' => 5]);
        $eAuto = Evaluacion::create(['curso_id' => $curso->id, 'materia_id' => $mat1->id, 'periodo_id' => $t1->id, 'titulo' => 'Auto', 'criterio' => 'autoevaluacion', 'puntaje_maximo' => 5, 'peso_porcentual' => 5, 'orden' => 6]);

        Calificacion::create(['evaluacion_id' => $eSer->id, 'estudiante_id' => $est->id, 'nota' => 9]);
        Calificacion::create(['evaluacion_id' => $eSab1->id, 'estudiante_id' => $est->id, 'nota' => 38]);
        Calificacion::create(['evaluacion_id' => $eSab2->id, 'estudiante_id' => $est->id, 'nota' => 35]);
        Calificacion::create(['evaluacion_id' => $eSab3->id, 'estudiante_id' => $est->id, 'nota' => 38]);
        Calificacion::create(['evaluacion_id' => $eHac->id, 'estudiante_id' => $est->id, 'nota' => 30]);
        Calificacion::create(['evaluacion_id' => $eAuto->id, 'estudiante_id' => $est->id, 'nota' => 4]);

        /** @var CalificacionCalculatorService $calService */
        $calService = app(CalificacionCalculatorService::class);
        $planillaT1 = $calService->calcularPromedioMateria($curso, $mat1, $t1->id);
        $estT1 = $planillaT1['estudiantes'][0];

        $this->assertSame(9.0, $estT1['dimensiones']['ser']);
        $this->assertSame(37.0, $estT1['dimensiones']['saber']);
        $this->assertSame(30.0, $estT1['dimensiones']['hacer']);
        $this->assertSame(76.0, $estT1['evaluacion_maestro']);
        $this->assertSame(4.0, $estT1['autoevaluacion']);
        $this->assertSame(80.0, $estT1['promedio']);
        $this->assertSame('DO', $estT1['valoracion_cualitativa']);

        /** @var CentralizadorService $centralizadorService */
        $centralizadorService = app(CentralizadorService::class);
        $trim = $centralizadorService->generarCentralizadorTrimestral($curso, $mat1);
        $this->assertSame('APROBADO', $trim['estudiantes'][0]['estado']);
        $this->assertSame(80.0, $trim['estudiantes'][0]['anual']['promedio_total']);
    }

    public function test_descarga_pdfs_carta_y_planificador_docx(): void
    {
        $this->seed(AcademicoSeeder::class);
        $docente = User::where('username', 'docente')->firstOrFail();
        $this->actingAs($docente);

        $curso = Curso::where('codigo', '6TO-SEC-A')->firstOrFail();
        $materia = $curso->materias()->firstOrFail();
        $periodo = $curso->periodos()->firstOrFail();

        $this->get(route('cursos.asistencia.pdf', ['curso' => $curso, 'anio' => now()->year, 'mes' => now()->month]))->assertOk();
        $this->get(route('cursos.notas.pdf', ['curso' => $curso, 'materia_id' => $materia->id, 'periodo_id' => $periodo->id]))->assertOk();
        $this->get(route('cursos.centralizador.pdf', $curso))->assertOk();

        $this->post(route('agentes.planificador.generar'), [
            'numero_pdc' => '1',
            'especialidad' => 'Matemática',
            'anio_escolaridad' => '6° de Secundaria',
            'trimestre' => 'Primer Trimestre',
            'fecha' => '17/12/2026',
            'contenidos' => 'Funciones y Límites',
        ])->assertRedirect();

        $plan = Planificacion::latest()->firstOrFail();
        $docx = $this->get(route('agentes.planificador.docx', $plan));
        $docx->assertOk();
        $this->assertStringStartsWith('PK', $docx->getContent());
    }
}
