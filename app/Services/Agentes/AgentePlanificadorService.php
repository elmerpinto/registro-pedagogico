<?php

namespace App\Services\Agentes;

use App\Models\ConfiguracionInstitucional;
use App\Models\Curso;
use App\Models\Materia;
use App\Services\Academico\CentralizadorService;
use Illuminate\Support\Facades\Http;

/**
 * Agente Planificador:
 * - Genera Planificaciones de Desarrollo Curricular (PDC) completas alineadas a la Resolución 01/2026
 *   para cualquier especialidad/área, año de escolaridad y lista de contenidos.
 * - Mantiene compatibilidad con los endpoints JSON del curso.
 */
class AgentePlanificadorService
{
    public function __construct(
        private readonly CentralizadorService $centralizadorService,
    ) {
    }

    public function prepararContexto(Curso $curso, ?int $materiaId = null, ?int $periodoId = null): array
    {
        $consolidado = $this->centralizadorService->generarCentralizador($curso, $periodoId);

        $periodos = $curso->periodos()->get()->map(fn ($p) => [
            'id' => $p->id,
            'codigo' => $p->codigo,
            'nombre' => $p->nombre,
            'orden' => $p->orden,
            'fecha_inicio' => $p->fecha_inicio?->toDateString(),
            'fecha_fin' => $p->fecha_fin?->toDateString(),
            'peso_porcentual' => (float) $p->peso_porcentual,
        ])->values()->all();

        $materias = $curso->materias()
            ->when($materiaId, fn ($q) => $q->where('id', $materiaId))
            ->get()
            ->map(function (Materia $m) use ($consolidado) {
                $stats = collect($consolidado['estadisticas_materias'])->firstWhere('materia_id', $m->id);

                return [
                    'id' => $m->id,
                    'codigo' => $m->codigo,
                    'nombre' => $m->nombre,
                    'area' => $m->area,
                    'horas_semanales' => $m->horas_semanales,
                    'docente' => $m->docente_display,
                    'estadisticas' => $stats,
                    'necesita_plan_refuerzo' => ($stats['cantidad_reprobados'] ?? 0) > 0,
                ];
            })->values()->all();

        return [
            'agente' => 'Agente Planificador',
            'etapa' => 'activo',
            'capacidades' => [
                'planificacion_curricular_pdc',
                'exportacion_word_docx_carta',
                'secuencias_didacticas',
            ],
            'curso' => $consolidado['curso'],
            'periodos' => $periodos,
            'materias' => $materias,
            'estudiantes_con_dificultad' => $consolidado['alertas'],
        ];
    }

    /**
     * Genera la estructura completa de un PDC (Resolución 01/2026) lista para previsualizar y exportar a .docx.
     */
    public function generarPdc(array $input, ConfiguracionInstitucional $config): array
    {
        $especialidad = trim((string) $input['especialidad']);
        $anio = trim((string) $input['anio_escolaridad']);
        $trimestre = trim((string) ($input['trimestre'] ?? ''));
        $fecha = trim((string) ($input['fecha'] ?? ''));
        $numeroPdc = trim((string) ($input['numero_pdc'] ?? '1'));

        $contenidos = $this->parsearContenidos((string) $input['contenidos']);
        $listaTexto = implode(', ', $contenidos);

        // Si existe GEMINI_API_KEY en .env, enriquecemos el contenido pedagógico con IA; si no, usamos el motor estructurado local.
        $generadoPorIa = $this->intentarEnriquecerConGemini($especialidad, $anio, $contenidos);

        $datosReferenciales = [
            'distrito_educativo' => (string) ($config->distrito_educativo ?? ''),
            'unidad_educativa' => (string) ($config->unidad_educativa ?? ''),
            'anio_escolaridad' => $anio,
            'nivel' => 'Educación Secundaria Comunitaria Productiva',
            'maestra_o' => (string) ($config->nombre_docente ?? ''),
            'area' => $especialidad,
            'trimestre' => $trimestre,
            'fecha' => $fecha,
        ];

        if ($generadoPorIa !== null) {
            return [
                'numero_pdc' => $numeroPdc,
                'motor' => 'gemini_api',
                'datos_referenciales' => $datosReferenciales,
                'objetivo_holistico' => $generadoPorIa['objetivo_holistico'],
                'filas' => $generadoPorIa['filas'],
            ];
        }

        $esIdioma = str_contains(mb_strtolower($especialidad), 'extranjera')
            || str_contains(mb_strtolower($especialidad), 'inglés')
            || str_contains(mb_strtolower($especialidad), 'ingles');

        $objetivoHolistico = $esIdioma
            ? "Fortalecemos valores de respeto intercultural, responsabilidad y trabajo comunitario (SER), mediante el estudio comprensivo y contextualizado de {$listaTexto} en el área de {$especialidad} para {$anio} (SABER), desarrollando actividades comunicativas orales, escritas y dialógicas en situaciones reales de la comunidad (HACER), para asumir una postura crítica, propositiva y participativa orientada al Vivir Bien (DECIDIR)."
            : "Promovemos actitudes de respeto, honestidad y responsabilidad socio-comunitaria (SER), a través del análisis reflexivo y aplicación de {$listaTexto} en el área de {$especialidad} correspondiente a {$anio} (SABER), mediante la resolución de problemas, experimentación y producción de saberes prácticos en su contexto (HACER), contribuyendo a la transformación productiva y al pensamiento crítico de la comunidad (DECIDIR).";

        $objetivoAprendizaje = $esIdioma
            ? "Comprende, produce e interactúa de forma oral y escrita empleando {$listaTexto} en situaciones comunicativas cotidianas de su entorno educativo y comunitario."
            : "Analiza, comprende y aplica {$listaTexto} mediante procedimientos metodológicos, resolución de situaciones problemáticas y productos contextualizados de {$especialidad}.";

        $momentos = $esIdioma
            ? [
                'practica' => [
                    'periodos' => '2 periodos',
                    'texto' => "Exploración situacional y diálogo inicial en contexto real sobre {$listaTexto}, activando vocabulario previo mediante dinámicas auditivas, tarjetas visuales e interacción guiada en parejas.",
                ],
                'teoria' => [
                    'periodos' => '2 periodos',
                    'texto' => "Sistematización participativa de estructuras lingüísticas, reglas gramaticales, pronunciación y vocabulario clave vinculados a {$listaTexto} mediante esquemas y ejemplos comparativos.",
                ],
                'valoracion' => [
                    'periodos' => '2 periodos',
                    'texto' => "Reflexión crítica en plenaria sobre la importancia comunicativa, el respeto a la diversidad cultural y la utilidad práctica de {$listaTexto} en la vida cotidiana y académica.",
                ],
                'produccion' => [
                    'periodos' => '2 periodos',
                    'texto' => "Elaboración y socialización de diálogos, fichas prácticas o textos breves contextualizados integrando {$listaTexto} con apoyo docente y autoevaluación formativa.",
                ],
            ]
            : [
                'practica' => [
                    'periodos' => '2 periodos',
                    'texto' => "Indagación diagnóstica y contacto directo con situaciones reales del entorno relacionadas con {$listaTexto}, promoviendo preguntas problematizadoras y trabajo colaborativo.",
                ],
                'teoria' => [
                    'periodos' => '2 periodos',
                    'texto' => "Construcción conceptual, análisis de principios, procedimientos y sistematización organizada de {$listaTexto} mediante organizadores gráficos y modelación guiada.",
                ],
                'valoracion' => [
                    'periodos' => '2 periodos',
                    'texto' => "Valoración crítica y dialógica sobre el impacto, utilidad e importancia de {$listaTexto} en la resolución de necesidades del contexto escolar y comunitario.",
                ],
                'produccion' => [
                    'periodos' => '2 periodos',
                    'texto' => "Resolución de guías prácticas, elaboración de productos tangibles o exposiciones demostrativas aplicando {$listaTexto} con rigor técnico y creatividad.",
                ],
            ];

        $recursos = $esIdioma
            ? [
                'Texto guía y cuaderno de apuntes del área',
                'Tarjetas léxicas (flashcards) y láminas visuales',
                'Reproductor de audio y fichas de trabajo impreso',
                'Pizarra, marcadores y diccionario bilingüe',
            ]
            : [
                'Texto guía y cuaderno de trabajo del estudiante',
                'Guías prácticas y fichas de ejercicios contextualizados',
                'Pizarra, marcadores, material concreto y láminas',
                'Recursos digitales de apoyo y calculadora/instrumentos del área',
            ];

        $criterios = [
            'ser' => 'Demuestra respeto, puntualidad, responsabilidad y cooperación solidaria en las actividades individuales y grupales.',
            'saber' => "Comprende e identifica con claridad los fundamentos, conceptos y estructuras de {$listaTexto} en {$especialidad}.",
            'hacer' => "Aplica de manera práctica y coherente {$listaTexto} en producciones orales, escritas o resolución de ejercicios del contexto.",
        ];

        return [
            'numero_pdc' => $numeroPdc,
            'motor' => 'planificador_estructurado',
            'datos_referenciales' => $datosReferenciales,
            'objetivo_holistico' => $objetivoHolistico,
            'filas' => [
                [
                    'objetivo_aprendizaje' => $objetivoAprendizaje,
                    'contenidos' => $contenidos,
                    'momentos' => $momentos,
                    'recursos' => $recursos,
                    'criterios' => $criterios,
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function parsearContenidos(string $raw): array
    {
        $partes = preg_split('/[\r\n,;]+/', $raw) ?: [];
        $limpios = array_values(array_filter(array_map(fn ($s) => trim((string) $s), $partes)));

        return ! empty($limpios) ? $limpios : [trim($raw)];
    }

    private function intentarEnriquecerConGemini(string $especialidad, string $anio, array $contenidos): ?array
    {
        $apiKey = env('GEMINI_API_KEY');
        if (empty($apiKey)) {
            return null;
        }

        try {
            $lista = implode("\n- ", $contenidos);
            $prompt = "Eres especialista en planificación curricular boliviana (Resolución 01/2026) de Educación Secundaria Comunitaria Productiva.\n"
                . "Genera un JSON válido (sin markdown) para un PDC del área/especialidad: \"{$especialidad}\", Año de escolaridad: \"{$anio}\", Contenidos:\n- {$lista}\n\n"
                . "Devuelve EXACTAMENTE este esquema JSON:\n"
                . '{"objetivo_holistico":"...","filas":[{"objetivo_aprendizaje":"...","contenidos":["..."],"momentos":{"practica":{"periodos":"2 periodos","texto":"..."},"teoria":{"periodos":"2 periodos","texto":"..."},"valoracion":{"periodos":"2 periodos","texto":"..."},"produccion":{"periodos":"2 periodos","texto":"..."}},"recursos":["..."],"criterios":{"ser":"...","saber":"...","hacer":"..."}}]}';

            $response = Http::timeout(20)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}",
                [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]
            );

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            $decoded = is_string($text) ? json_decode($text, true) : null;

            if (is_array($decoded) && ! empty($decoded['objetivo_holistico']) && ! empty($decoded['filas'][0])) {
                return $decoded;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
