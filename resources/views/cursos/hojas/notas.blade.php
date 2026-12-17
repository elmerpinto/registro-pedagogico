@extends('layouts.app')

@section('title', "Hoja 3: Calificaciones — {$curso->nombre_completo}")

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('cursos.nomina', $curso) }}">{{ $curso->nombre_completo }}</a>
    <span>/</span>
    <strong>Registro de Calificaciones</strong>
@endsection

@section('content')
    @include('cursos.partials.tabs')

    @php
        $fmt = fn ($val) => $val !== null ? (string) ((int) round((float) $val)) : '—';
    @endphp

    <!-- Selector rápido de los 3 Trimestres + Descarga PDF Carta -->
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Registro de Calificaciones — {{ $materiaSeleccionada->nombre }}</h2>
                <div style="font-size:0.78rem; color:var(--text-muted);">
                    Solo números enteros (sin decimales ni 0) &bull; Límites: Ser (1–10), Saber (1–45), Hacer (1–40), Autoevaluación (1–5).
                </div>
            </div>
            @if ($materiaSeleccionada && $periodoSeleccionado)
                <a
                    href="{{ route('cursos.notas.pdf', ['curso' => $curso, 'materia_id' => $materiaSeleccionada->id, 'periodo_id' => $periodoSeleccionado->id]) }}"
                    class="btn btn-primary btn-sm"
                >
                    ⬇ Descargar PDF (Carta)
                </a>
            @endif
        </div>
        <div class="card-body" style="padding-bottom:0.75rem;">
            <div class="trim-switcher" style="margin-bottom:0;">
                @foreach ($periodos as $per)
                    <a
                        href="{{ route('cursos.notas', ['curso' => $curso, 'periodo_id' => $per->id]) }}"
                        class="trim-pill {{ $periodoSeleccionado?->id === $per->id ? 'active' : '' }}"
                    >
                        Registro {{ $per->nombre }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @if ($materiaSeleccionada && $periodoSeleccionado && $planilla)
        @php
            $evals = collect($planilla['evaluaciones']);
            $evalSer = $evals->where('criterio', 'ser')->values();
            $evalSaber = $evals->where('criterio', 'saber')->values();
            $evalHacer = $evals->where('criterio', 'hacer')->values();
            $evalAuto = $evals->where('criterio', 'autoevaluacion')->values();

            $colSer = $evalSer->count() + 1;
            $colSaber = $evalSaber->count() + 1;
            $colHacer = $evalHacer->count() + 1;
            $colMaestroTotal = $colSer + $colSaber + $colHacer + 1;
            $colAuto = $evalAuto->count() + 1;
        @endphp

        <!-- Agregar nueva actividad evaluativa en Ser / Saber / Hacer / Autoevaluación -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">+ Agregar Actividad en {{ $periodoSeleccionado->nombre }}</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('cursos.evaluaciones.store', $curso) }}" class="form-grid" style="align-items:end;">
                    @csrf
                    <input type="hidden" name="materia_id" value="{{ $materiaSeleccionada->id }}">
                    <input type="hidden" name="periodo_id" value="{{ $periodoSeleccionado->id }}">

                    <div class="form-group" style="margin:0;">
                        <label for="titulo">Nombre de la Actividad (aparecerá arriba de la columna) *</label>
                        <input id="titulo" name="titulo" type="text" class="form-control" placeholder="ej. EXAMEN PARCIAL, PRÁCTICA 1..." required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="criterio">Dimensión / Criterio</label>
                        <select id="criterio" name="criterio" class="form-control">
                            @foreach ($criterios as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="puntaje_maximo">Puntaje Máx. (Entero)</label>
                        <input id="puntaje_maximo" name="puntaje_maximo" type="number" step="1" min="1" max="45" class="form-control" value="10">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-accent btn-block">+ Añadir Actividad</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Planilla Formato Oficial Excel (Evaluación Maestro 95 + Autoevaluación 5 = Promedio Total 100) -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">{{ $curso->nombre_completo }} — {{ $periodoSeleccionado->nombre }}</h2>
                    <div style="font-size:0.78rem; color:var(--text-muted);">
                        {{ $configInstitucional->unidad_educativa }} &bull; Docente: {{ $configInstitucional->nombre_docente }} ({{ $materiaSeleccionada->nombre }})
                    </div>
                </div>
                <span class="badge badge-info">
                    Promedio curso: {{ $planilla['estadisticas']['promedio_materia'] !== null ? $fmt($planilla['estadisticas']['promedio_materia']) : 'N/D' }}
                </span>
            </div>
            <div class="card-body">
                @if ($evals->isEmpty())
                    <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:6px; padding:0.75rem 1rem; margin-bottom:1rem; font-size:0.84rem; color:#1E40AF;">
                        Este trimestre aún no tiene actividades registradas. Usa el formulario superior <strong>+ Agregar Actividad</strong> para crear las columnas de calificación (Ser, Saber, Hacer o Autoevaluación).
                    </div>
                @endif

                <form id="formGuardarNotas" method="POST" action="{{ route('cursos.notas.guardar', $curso) }}">
                    @csrf
                    <input type="hidden" name="materia_id" value="{{ $materiaSeleccionada->id }}">
                    <input type="hidden" name="periodo_id" value="{{ $periodoSeleccionado->id }}">

                    <div class="table-responsive-sheet">
                        <table class="excel-sheet-table">
                            <thead>
                                <!-- Fila 1: Súper encabezados -->
                                <tr>
                                    <th rowspan="3" class="sticky-col-1 text-center excel-bg-white">N°</th>
                                    <th rowspan="3" class="sticky-col-2 text-center excel-bg-white">APELLIDOS Y NOMBRES</th>
                                    <th colspan="{{ $colMaestroTotal }}" class="text-center excel-bg-gold">
                                        EVALUACION DEL MAESTRO (95 PUNTOS)
                                    </th>
                                    <th colspan="{{ $colAuto }}" class="text-center excel-bg-green">
                                        AUTOEVALUACIÓN (5)
                                    </th>
                                    <th rowspan="3" class="text-center excel-bg-blue" style="min-width:44px;">
                                        <div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO TOTAL</span></div>
                                    </th>
                                    <th rowspan="3" class="text-center excel-bg-gold" style="min-width:78px;">
                                        <div class="excel-rot-wrap"><span class="excel-rot-text">ESTADO</span></div>
                                    </th>
                                </tr>
                                <!-- Fila 2: Dimensiones -->
                                <tr>
                                    <th colspan="{{ $colSer }}" class="text-center excel-bg-blue">SER (10)</th>
                                    <th colspan="{{ $colSaber }}" class="text-center excel-bg-blue">SABER (45)</th>
                                    <th colspan="{{ $colHacer }}" class="text-center excel-bg-blue">HACER (40)</th>
                                    <th rowspan="2" class="text-center excel-bg-gold" style="min-width:42px;">
                                        <div class="excel-rot-wrap"><span class="excel-rot-text">TOTAL</span></div>
                                    </th>
                                    @foreach ($evalAuto as $ev)
                                        <th rowspan="2" class="text-center excel-bg-white" style="min-width:54px;">
                                            <div class="excel-rot-wrap">
                                                <span class="excel-rot-text">{{ strtoupper($ev['titulo']) }}</span>
                                                <span style="font-size:0.62rem; color:#64748B;">1–{{ (int) min($ev['puntaje_maximo'], 5) }}</span>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th rowspan="2" class="text-center excel-bg-green" style="min-width:44px;">
                                        <div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div>
                                    </th>
                                </tr>
                                <!-- Fila 3: Actividades verticales creadas por el usuario y promedios por dimensión -->
                                <tr>
                                    @foreach ($evalSer as $ev)
                                        <th class="text-center excel-bg-white" style="min-width:54px;">
                                            <div class="excel-rot-wrap">
                                                <span class="excel-rot-text">{{ strtoupper($ev['titulo']) }}</span>
                                                <span style="font-size:0.62rem; color:#64748B;">1–{{ (int) min($ev['puntaje_maximo'], 10) }}</span>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th class="text-center excel-bg-blue" style="min-width:44px;">
                                        <div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div>
                                    </th>

                                    @foreach ($evalSaber as $ev)
                                        <th class="text-center excel-bg-white" style="min-width:54px;">
                                            <div class="excel-rot-wrap">
                                                <span class="excel-rot-text">{{ strtoupper($ev['titulo']) }}</span>
                                                <span style="font-size:0.62rem; color:#64748B;">1–{{ (int) min($ev['puntaje_maximo'], 45) }}</span>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th class="text-center excel-bg-blue" style="min-width:44px;">
                                        <div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div>
                                    </th>

                                    @foreach ($evalHacer as $ev)
                                        <th class="text-center excel-bg-white" style="min-width:54px;">
                                            <div class="excel-rot-wrap">
                                                <span class="excel-rot-text">{{ strtoupper($ev['titulo']) }}</span>
                                                <span style="font-size:0.62rem; color:#64748B;">1–{{ (int) min($ev['puntaje_maximo'], 40) }}</span>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th class="text-center excel-bg-blue" style="min-width:44px;">
                                        <div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO</span></div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($planilla['estudiantes'] as $idx => $est)
                                    <tr data-grade-row data-nota-minima="{{ $planilla['nota_aprobacion'] }}">
                                        <td class="sticky-col-1 text-center"><strong>{{ $idx + 1 }}</strong></td>
                                        <td class="sticky-col-2"><strong>{{ strtoupper($est['nombre_completo']) }}</strong></td>

                                        {{-- SER --}}
                                        @foreach ($evalSer as $ev)
                                            @php
                                                $nota = $est['notas'][$ev['id']]['nota'] ?? null;
                                                $maxInput = (int) min($ev['puntaje_maximo'], 10);
                                            @endphp
                                            <td class="text-center">
                                                <input type="number" step="1" min="1" max="{{ $maxInput }}" inputmode="numeric"
                                                    data-criterio="ser" data-max="{{ $maxInput }}"
                                                    name="notas[{{ $est['estudiante_id'] }}][{{ $ev['id'] }}]"
                                                    value="{{ $nota !== null ? (int) $nota : '' }}" class="excel-grade-input">
                                            </td>
                                        @endforeach
                                        <td class="text-center excel-bg-gray" data-dim-out="ser"><strong>{{ $fmt($est['dimensiones']['ser']) }}</strong></td>

                                        {{-- SABER --}}
                                        @foreach ($evalSaber as $ev)
                                            @php
                                                $nota = $est['notas'][$ev['id']]['nota'] ?? null;
                                                $maxInput = (int) min($ev['puntaje_maximo'], 45);
                                            @endphp
                                            <td class="text-center">
                                                <input type="number" step="1" min="1" max="{{ $maxInput }}" inputmode="numeric"
                                                    data-criterio="saber" data-max="{{ $maxInput }}"
                                                    name="notas[{{ $est['estudiante_id'] }}][{{ $ev['id'] }}]"
                                                    value="{{ $nota !== null ? (int) $nota : '' }}" class="excel-grade-input">
                                            </td>
                                        @endforeach
                                        <td class="text-center excel-bg-gray" data-dim-out="saber"><strong>{{ $fmt($est['dimensiones']['saber']) }}</strong></td>

                                        {{-- HACER --}}
                                        @foreach ($evalHacer as $ev)
                                            @php
                                                $nota = $est['notas'][$ev['id']]['nota'] ?? null;
                                                $maxInput = (int) min($ev['puntaje_maximo'], 40);
                                            @endphp
                                            <td class="text-center">
                                                <input type="number" step="1" min="1" max="{{ $maxInput }}" inputmode="numeric"
                                                    data-criterio="hacer" data-max="{{ $maxInput }}"
                                                    name="notas[{{ $est['estudiante_id'] }}][{{ $ev['id'] }}]"
                                                    value="{{ $nota !== null ? (int) $nota : '' }}" class="excel-grade-input">
                                            </td>
                                        @endforeach
                                        <td class="text-center excel-bg-gray" data-dim-out="hacer"><strong>{{ $fmt($est['dimensiones']['hacer']) }}</strong></td>

                                        {{-- TOTAL EVALUACIÓN DEL MAESTRO (95 pts) --}}
                                        <td class="text-center excel-bg-gold" data-maestro-out>{{ $fmt($est['evaluacion_maestro']) }}</td>

                                        {{-- AUTOEVALUACIÓN (5 pts) --}}
                                        @foreach ($evalAuto as $ev)
                                            @php
                                                $nota = $est['notas'][$ev['id']]['nota'] ?? null;
                                                $maxInput = (int) min($ev['puntaje_maximo'], 5);
                                            @endphp
                                            <td class="text-center">
                                                <input type="number" step="1" min="1" max="{{ $maxInput }}" inputmode="numeric"
                                                    data-criterio="autoevaluacion" data-max="{{ $maxInput }}"
                                                    name="notas[{{ $est['estudiante_id'] }}][{{ $ev['id'] }}]"
                                                    value="{{ $nota !== null ? (int) $nota : '' }}" class="excel-grade-input">
                                            </td>
                                        @endforeach
                                        <td class="text-center excel-bg-green" data-dim-out="autoevaluacion">{{ $fmt($est['dimensiones']['autoevaluacion']) }}</td>

                                        {{-- PROMEDIO TOTAL (100 pts) --}}
                                        <td class="text-center excel-bg-blue">
                                            <strong data-total-out style="color:{{ $est['promedio'] !== null ? ($est['aprobado'] ? '#0F5132' : '#B91C1C') : '#64748B' }};">
                                                {{ $fmt($est['promedio']) }}
                                            </strong>
                                        </td>

                                        {{-- ESTADO --}}
                                        <td class="text-center">
                                            <strong data-estado-out style="font-size:0.74rem; color:{{ $est['aprobado'] === null ? '#64748B' : ($est['aprobado'] ? '#0F5132' : '#B91C1C') }};">
                                                @if ($est['aprobado'] === null)
                                                    SIN NOTAS
                                                @elseif ($est['aprobado'])
                                                    APROBADO
                                                @else
                                                    REPROBADO
                                                @endif
                                            </strong>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $colMaestroTotal + $colAuto + 4 }}" class="text-center" style="padding:1.5rem;">
                                            No hay estudiantes activos en este curso. Regístralos en Hoja 1: Nómina.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if (count($planilla['estudiantes']) > 0 && $evals->isNotEmpty())
                        <div style="margin-top:1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                            <span style="font-size:0.78rem; color:var(--text-muted);">
                                Puedes editar cualquier casilla (enteros de 1 hasta el tope) y guardar para actualizar sin duplicar datos.
                            </span>
                            <button type="submit" class="btn btn-primary">
                                Guardar Calificaciones de {{ $periodoSeleccionado->nombre }}
                            </button>
                        </div>
                    @endif
                </form>

                {{-- Quitar actividad creada --}}
                @if ($evals->isNotEmpty())
                    <div style="margin-top:1rem; padding-top:0.85rem; border-top:1px solid var(--border); display:flex; flex-wrap:wrap; gap:0.45rem; align-items:center;">
                        <span style="font-size:0.76rem; color:var(--text-muted); font-weight:600;">Administrar actividades:</span>
                        @foreach ($evals as $ev)
                            <form method="POST" action="{{ route('cursos.evaluaciones.destroy', [$curso, $ev['id']]) }}" onsubmit="return confirm('¿Eliminar actividad {{ $ev['titulo'] }}?');" style="margin:0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger-outline" style="font-size:0.72rem; padding:0.2rem 0.5rem;">
                                    &times; {{ $ev['titulo'] }} ({{ strtoupper($ev['criterio']) }})
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
@endsection
