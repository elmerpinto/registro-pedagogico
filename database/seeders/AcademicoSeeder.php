<?php

namespace Database\Seeders;

use App\Models\Asistencia;
use App\Models\Calificacion;
use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Evaluacion;
use App\Models\Materia;
use App\Models\Periodo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AcademicoSeeder extends Seeder
{
    public function run(): void
    {
        $director = User::updateOrCreate(
            ['email' => 'director@colegio.edu'],
            [
                'name' => 'Lic. Carlos Mendoza Quispe',
                'username' => 'director',
                'password' => Hash::make('password'),
                'role' => 'director',
                'especialidad' => 'Gestión Educativa',
                'activo' => true,
            ]
        );

        $docente = User::updateOrCreate(
            ['email' => 'docente@colegio.edu'],
            [
                'name' => 'Prof. Valeria Rojas Paredes',
                'username' => 'docente',
                'password' => Hash::make('password'),
                'role' => 'docente',
                'especialidad' => 'Matemática y Física',
                'activo' => true,
            ]
        );

        $anioActual = (int) now()->year;
        $mesActual = (int) now()->month;

        ConfiguracionInstitucional::query()->updateOrCreate(
            ['id' => 1],
            [
                'nombre_docente' => $docente->name,
                'especialidad' => 'Matemática',
                'unidad_educativa' => 'U.E. Técnico Humanística Simón Bolívar',
                'distrito_educativo' => 'Distrito Educativo Central',
                'director' => $director->name,
                'gestion_actual' => $anioActual,
            ]
        );

        $curso5B = Curso::updateOrCreate(
            ['codigo' => '5TO-SEC-B'],
            [
                'anio_escolaridad' => 5,
                'nombre' => '5° de Secundaria',
                'paralelo' => 'B',
                'nivel' => 'Educación Secundaria Comunitaria Productiva',
                'gestion' => $anioActual,
                'turno' => 'Mañana',
                'docente_tutor_id' => $docente->id,
                'nota_aprobacion' => 51.00,
                'nota_maxima' => 100.00,
                'umbral_asistencia_minima' => 80.00,
                'activo' => true,
            ]
        );

        $this->seedCursoCompleto($curso5B, $docente, $director, $anioActual, $mesActual, false);

        $curso6A = Curso::updateOrCreate(
            ['codigo' => '6TO-SEC-A'],
            [
                'anio_escolaridad' => 6,
                'nombre' => '6° de Secundaria',
                'paralelo' => 'A',
                'nivel' => 'Educación Secundaria Comunitaria Productiva',
                'gestion' => $anioActual,
                'turno' => 'Mañana',
                'docente_tutor_id' => $docente->id,
                'nota_aprobacion' => 51.00,
                'nota_maxima' => 100.00,
                'umbral_asistencia_minima' => 80.00,
                'activo' => true,
            ]
        );

        $this->seedCursoCompleto($curso6A, $docente, $director, $anioActual, $mesActual, true);
    }

    private function seedCursoCompleto(
        Curso $curso,
        User $docente,
        User $director,
        int $anio,
        int $mes,
        bool $principal
    ): void {
        $periodosData = [
            ['codigo' => 'T1', 'nombre' => 'Primer Trimestre', 'orden' => 1, 'peso' => 33.33, 'inicio' => "{$anio}-02-02", 'fin' => "{$anio}-05-08"],
            ['codigo' => 'T2', 'nombre' => 'Segundo Trimestre', 'orden' => 2, 'peso' => 33.33, 'inicio' => "{$anio}-05-11", 'fin' => "{$anio}-08-21"],
            ['codigo' => 'T3', 'nombre' => 'Tercer Trimestre', 'orden' => 3, 'peso' => 33.34, 'inicio' => "{$anio}-08-24", 'fin' => "{$anio}-11-27"],
        ];

        $periodos = [];
        foreach ($periodosData as $p) {
            $periodos[$p['codigo']] = Periodo::updateOrCreate(
                ['curso_id' => $curso->id, 'codigo' => $p['codigo']],
                [
                    'nombre' => $p['nombre'],
                    'orden' => $p['orden'],
                    'peso_porcentual' => $p['peso'],
                    'fecha_inicio' => $p['inicio'],
                    'fecha_fin' => $p['fin'],
                    'activo' => true,
                    'cerrado' => false,
                ]
            );
        }

        // Un solo curso de secundaria pertenece al área del docente
        $materia = Materia::updateOrCreate(
            ['curso_id' => $curso->id, 'codigo' => 'MAT'],
            [
                'nombre' => 'Matemática',
                'area' => 'Ciencia, Tecnología y Producción',
                'docente_id' => $docente->id,
                'docente_nombre' => $docente->name,
                'horas_semanales' => 4,
                'orden' => 1,
                'activa' => true,
            ]
        );

        $estudiantesBase = $principal
            ? [
                ['apellidos' => 'Alarcón Mendoza', 'nombres' => 'Lucía Fernanda', 'genero' => 'F', 'base' => 94, 'asist_perfil' => 'excelente', 'dir' => 'Av. Principal #124'],
                ['apellidos' => 'Benítez Cuéllar', 'nombres' => 'Mateo Alejandro', 'genero' => 'M', 'base' => 89, 'asist_perfil' => 'excelente', 'dir' => 'Calle Sucre #45'],
                ['apellidos' => 'Camacho Rivera', 'nombres' => 'Valentina Sofía', 'genero' => 'F', 'base' => 92, 'asist_perfil' => 'excelente', 'dir' => 'Barrio Central #89'],
                ['apellidos' => 'Delgado Zeballos', 'nombres' => 'Sebastián Andrés', 'genero' => 'M', 'base' => 76, 'asist_perfil' => 'regular', 'dir' => 'Zona Norte s/n'],
                ['apellidos' => 'Escalante Paz', 'nombres' => 'Camila Belén', 'genero' => 'F', 'base' => 87, 'asist_perfil' => 'buena', 'dir' => 'Av. América #312'],
                ['apellidos' => 'Flores Justiniano', 'nombres' => 'Diego Armando', 'genero' => 'M', 'base' => 46, 'asist_perfil' => 'riesgo', 'dir' => 'Calle Bolívar #19'],
                ['apellidos' => 'Guzmán Tapia', 'nombres' => 'Adriana Nicole', 'genero' => 'F', 'base' => 91, 'asist_perfil' => 'excelente', 'dir' => 'Urb. Los Pinos #7'],
                ['apellidos' => 'Herrera Vargas', 'nombres' => 'Gabriel Ignacio', 'genero' => 'M', 'base' => 68, 'asist_perfil' => 'regular', 'dir' => 'Calle Murillo #221'],
                ['apellidos' => 'Ibarra Salvatierra', 'nombres' => 'Mariana Isabel', 'genero' => 'F', 'base' => 83, 'asist_perfil' => 'buena', 'dir' => 'Av. Libertad #90'],
                ['apellidos' => 'Jiménez Rocha', 'nombres' => 'Rodrigo Fabián', 'genero' => 'M', 'base' => 43, 'asist_perfil' => 'critico', 'dir' => 'Zona Sur #54'],
                ['apellidos' => 'López Montero', 'nombres' => 'Isabella Alejandra', 'genero' => 'F', 'base' => 88, 'asist_perfil' => 'excelente', 'dir' => 'Calle Ayacucho #15'],
                ['apellidos' => 'Morales Suárez', 'nombres' => 'Joaquín Eduardo', 'genero' => 'M', 'base' => 73, 'asist_perfil' => 'buena', 'dir' => 'Av. 6 de Agosto #400'],
            ]
            : [
                ['apellidos' => 'Aguilar Céspedes', 'nombres' => 'Paola Andrea', 'genero' => 'F', 'base' => 90, 'asist_perfil' => 'excelente', 'dir' => 'Av. Central #10'],
                ['apellidos' => 'Bravo Hinojosa', 'nombres' => 'Lucas Emiliano', 'genero' => 'M', 'base' => 84, 'asist_perfil' => 'buena', 'dir' => 'Calle Junín #22'],
                ['apellidos' => 'Castillo Ortiz', 'nombres' => 'Renata Milagros', 'genero' => 'F', 'base' => 93, 'asist_perfil' => 'excelente', 'dir' => 'Barrio Jardín #8'],
                ['apellidos' => 'Dávila Torrico', 'nombres' => 'Santiago Nicolás', 'genero' => 'M', 'base' => 48, 'asist_perfil' => 'riesgo', 'dir' => 'Zona Este #14'],
                ['apellidos' => 'Eguez Peñaranda', 'nombres' => 'Antonella Luciana', 'genero' => 'F', 'base' => 79, 'asist_perfil' => 'buena', 'dir' => 'Av. Las Américas #65'],
                ['apellidos' => 'Fuentes Zambrana', 'nombres' => 'Bruno Ezequiel', 'genero' => 'M', 'base' => 72, 'asist_perfil' => 'regular', 'dir' => 'Calle Potosí #31'],
                ['apellidos' => 'Gómez Llanos', 'nombres' => 'Daniela Victoria', 'genero' => 'F', 'base' => 86, 'asist_perfil' => 'buena', 'dir' => 'Calle Oruro #77'],
                ['apellidos' => 'Hurtado Soliz', 'nombres' => 'Tomás Leonardo', 'genero' => 'M', 'base' => 64, 'asist_perfil' => 'regular', 'dir' => 'Av. Circunvalación #9'],
            ];

        $estudiantes = [];
        foreach ($estudiantesBase as $idx => $est) {
            $num = $idx + 1;
            $rude = sprintf('80980%02d%04d', $curso->id, $num);
            $estudianteModel = Estudiante::updateOrCreate(
                ['curso_id' => $curso->id, 'numero_lista' => $num],
                [
                    'codigo_rude' => $rude,
                    'nombre_completo' => "{$est['apellidos']} {$est['nombres']}",
                    'apellidos' => $est['apellidos'],
                    'nombres' => $est['nombres'],
                    'documento_identidad' => sprintf('%d%06d', $curso->id + 7, 102340 + $num),
                    'genero' => $est['genero'],
                    'email_apoderado' => "apoderado.{$curso->id}.{$num}@correo.edu",
                    'telefono_apoderado' => sprintf('7%07d', 2100000 + $curso->id * 100 + $num),
                    'direccion' => $est['dir'],
                    'estado' => 'activo',
                ]
            );
            $estudiantes[] = ['model' => $estudianteModel, 'meta' => $est];
        }

        // Generar asistencias de los primeros 10 días hábiles del mes actual
        $fechaCursor = Carbon::create($anio, $mes, 1);
        $diasHabiles = [];
        $diasMes = $fechaCursor->daysInMonth;
        for ($d = 1; $d <= $diasMes && count($diasHabiles) < 10; $d++) {
            $fecha = Carbon::create($anio, $mes, $d);
            if (! $fecha->isWeekend()) {
                $diasHabiles[] = $fecha;
            }
        }

        foreach ($estudiantes as $estIdx => $estItem) {
            $perfil = $estItem['meta']['asist_perfil'];
            foreach ($diasHabiles as $diaIdx => $fecha) {
                $estado = match ($perfil) {
                    'excelente' => ($estIdx === 2 && $diaIdx === 6) ? Asistencia::ESTADO_ATRASO : Asistencia::ESTADO_PRESENTE,
                    'buena' => ($diaIdx === ($estIdx % 9)) ? Asistencia::ESTADO_LICENCIA : (($diaIdx === 4 && $estIdx % 2 === 0) ? Asistencia::ESTADO_ATRASO : Asistencia::ESTADO_PRESENTE),
                    'regular' => in_array($diaIdx, [2, 7], true) ? Asistencia::ESTADO_FALTA : ($diaIdx === 5 ? Asistencia::ESTADO_ATRASO : Asistencia::ESTADO_PRESENTE),
                    'riesgo' => in_array($diaIdx, [1, 4, 6, 8], true) ? Asistencia::ESTADO_FALTA : ($diaIdx === 3 ? Asistencia::ESTADO_ATRASO : Asistencia::ESTADO_PRESENTE),
                    'critico' => in_array($diaIdx, [0, 2, 4, 5, 7, 9], true) ? Asistencia::ESTADO_FALTA : Asistencia::ESTADO_ATRASO,
                    default => Asistencia::ESTADO_PRESENTE,
                };

                Asistencia::updateOrCreate(
                    [
                        'curso_id' => $curso->id,
                        'estudiante_id' => $estItem['model']->id,
                        'fecha' => $fecha->toDateString(),
                    ],
                    [
                        'periodo_id' => $periodos['T1']->id,
                        'estado' => $estado,
                        'observacion' => $estado === Asistencia::ESTADO_LICENCIA ? 'Justificado por apoderado' : null,
                        'registrado_por' => $director->id,
                    ]
                );
            }
        }

        // Actividades de ejemplo con calificaciones ENTERAS (1..10, 1..45, 1..40, 1..5)
        $evalTemplates = [
            ['titulo' => 'Puntualidad y Respeto', 'criterio' => 'ser', 'peso' => 10, 'max' => 10, 'orden' => 1],
            ['titulo' => 'Examen Parcial', 'criterio' => 'saber', 'peso' => 45, 'max' => 45, 'orden' => 2],
            ['titulo' => 'Práctica en Aula', 'criterio' => 'hacer', 'peso' => 40, 'max' => 40, 'orden' => 3],
            ['titulo' => 'Autoevaluación', 'criterio' => 'autoevaluacion', 'peso' => 5, 'max' => 5, 'orden' => 4],
        ];

        $periodoT1 = $periodos['T1'];
        foreach ($evalTemplates as $tplIdx => $tpl) {
            $evaluacion = Evaluacion::updateOrCreate(
                [
                    'curso_id' => $curso->id,
                    'materia_id' => $materia->id,
                    'periodo_id' => $periodoT1->id,
                    'orden' => $tpl['orden'],
                ],
                [
                    'titulo' => $tpl['titulo'],
                    'criterio' => $tpl['criterio'],
                    'fecha' => Carbon::create($anio, $mes, min(15 + $tplIdx, $diasMes))->toDateString(),
                    'puntaje_maximo' => $tpl['max'],
                    'peso_porcentual' => $tpl['peso'],
                ]
            );

            foreach ($estudiantes as $estIdx => $estItem) {
                $basePct = $estItem['meta']['base'];
                $variacion = (($estIdx * 3 + $tplIdx * 5) % 7) - 3;
                $pct = max(25, min(100, $basePct + $variacion));
                $notaEntera = max(1, min($tpl['max'], (int) round(($pct / 100) * $tpl['max'])));

                Calificacion::updateOrCreate(
                    [
                        'evaluacion_id' => $evaluacion->id,
                        'estudiante_id' => $estItem['model']->id,
                    ],
                    [
                        'nota' => $notaEntera,
                        'registrado_por' => $docente->id,
                    ]
                );
            }
        }
    }
}
