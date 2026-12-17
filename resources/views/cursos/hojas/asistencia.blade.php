@extends('layouts.app')

@section('title', "Hoja 2: Asistencia Mensual — {$curso->nombre_completo}")

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('cursos.nomina', $curso) }}">{{ $curso->nombre_completo }}</a>
    <span>/</span>
    <strong>Asistencia Mensual</strong>
@endsection

@section('content')
    @include('cursos.partials.tabs')

    <!-- KPIs mensuales -->
    <section class="kpi-grid">
        <div class="kpi-card accent-green">
            <div class="kpi-label">Asistencia Media ({{ $matriz['mes_nombre'] }})</div>
            <div class="kpi-value">{{ number_format($matriz['resumen_curso']['promedio_asistencia'], 2) }}%</div>
            <div class="kpi-meta">Umbral mínimo del curso: {{ number_format($matriz['umbral_asistencia_minima'], 0) }}%</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total Faltas del Mes</div>
            <div class="kpi-value">{{ $matriz['resumen_curso']['total_faltas'] }}</div>
            <div class="kpi-meta">Inasistencias sin licencia</div>
        </div>
        <div class="kpi-card accent-amber">
            <div class="kpi-label">Estudiantes en Riesgo</div>
            <div class="kpi-value">{{ $matriz['resumen_curso']['estudiantes_en_riesgo'] }}</div>
            <div class="kpi-meta">Por debajo de {{ number_format($matriz['umbral_asistencia_minima'], 0) }}%</div>
        </div>
        <div class="kpi-card accent-blue">
            <div class="kpi-label">Marcas Registradas</div>
            <div class="kpi-value">{{ $matriz['resumen_curso']['total_registros'] }}</div>
            <div class="kpi-meta">Cálculo automático determinista</div>
        </div>
    </section>

    <!-- Selector de Mes / Año y Toma Rápida del Día -->
    <div class="grid-2">
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Periodo Mensual y Reporte</h2>
                <a href="{{ route('cursos.asistencia.pdf', ['curso' => $curso, 'anio' => $anio, 'mes' => $mes]) }}" class="btn btn-primary btn-sm">
                    ⬇ Descargar PDF (Carta)
                </a>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('cursos.asistencia', $curso) }}" class="form-grid" style="align-items:end;">
                    <div class="form-group" style="margin:0;">
                        <label for="mes">Mes</label>
                        <select id="mes" name="mes" class="form-control">
                            @foreach ([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $num => $nombre)
                                <option value="{{ $num }}" {{ $mes === $num ? 'selected' : '' }}>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="anio">Año</label>
                        <input id="anio" name="anio" type="number" class="form-control" value="{{ $anio }}" min="2020" max="2099">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-accent btn-block">Cargar Mes</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Toma Rápida de Asistencia (Todo el Curso)</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('cursos.asistencia.guardar', $curso) }}" class="form-grid" style="align-items:end;">
                    @csrf
                    <input type="hidden" name="anio" value="{{ $anio }}">
                    <input type="hidden" name="mes" value="{{ $mes }}">
                    <input type="hidden" name="periodo_id" value="{{ $periodos->first()?->id }}">

                    <div class="form-group" style="margin:0;">
                        <label for="fecha_rapida">Fecha</label>
                        <input id="fecha_rapida" name="fecha_rapida" type="date" class="form-control" value="{{ sprintf('%04d-%02d-%02d', $anio, $mes, min(now()->day, count($matriz['dias']))) }}" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label for="estado_rapido">Estado masivo</label>
                        <select id="estado_rapido" name="estado_rapido" class="form-control">
                            <option value="presente">P — Todos Presentes</option>
                            <option value="licencia">L — Licencia / Feriado</option>
                            <option value="falta">F — Falta</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-success btn-block">Aplicar al Día</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <!-- Planilla Mensual Tipo Hoja de Excel -->
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Planilla Mensual: {{ $matriz['mes_nombre'] }} {{ $anio }}</h2>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:0.2rem;">
                    Códigos: <span class="badge badge-success">P: Presente</span>
                    <span class="badge badge-danger">F: Falta</span>
                    <span class="badge badge-warning">A: Atraso</span>
                    <span class="badge badge-info">L: Licencia</span>
                    &bull; % Asistencia = (Presentes + Atrasos + Licencias) / Total Días Registrados
                </div>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('cursos.asistencia.guardar', $curso) }}">
                @csrf
                <input type="hidden" name="anio" value="{{ $anio }}">
                <input type="hidden" name="mes" value="{{ $mes }}">
                <input type="hidden" name="periodo_id" value="{{ $periodos->first()?->id }}">

                <div class="table-responsive-sheet">
                    <table class="sheet-table">
                        <thead>
                            <tr>
                                <th class="sticky-col-1 text-center">N°</th>
                                <th class="sticky-col-2">Estudiante</th>
                                @foreach ($matriz['dias'] as $d)
                                    <th class="text-center {{ $d['es_fin_semana'] ? 'weekend-col' : '' }}" style="min-width:50px;">
                                        <div>{{ $d['dia'] }}</div>
                                        <div style="font-size:0.66rem; font-weight:400; opacity:0.8;">{{ $d['dia_semana'] }}</div>
                                    </th>
                                @endforeach
                                <th class="text-center" style="background:var(--green-700);">P</th>
                                <th class="text-center" style="background:#991B1B;">F</th>
                                <th class="text-center" style="background:var(--amber-700);">A</th>
                                <th class="text-center" style="background:var(--blue-600);">L</th>
                                <th class="text-center" style="background:var(--navy-800);">% Asist.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($matriz['estudiantes'] as $fila)
                                <tr>
                                    <td class="sticky-col-1 text-center"><strong>{{ $fila['numero_lista'] }}</strong></td>
                                    <td class="sticky-col-2">
                                        <strong>{{ $fila['nombre_completo'] }}</strong>
                                    </td>
                                    @foreach ($matriz['dias'] as $d)
                                        @php
                                            $actual = $fila['dias'][$d['fecha']]['estado'] ?? '';
                                        @endphp
                                        <td class="text-center {{ $d['es_fin_semana'] ? 'weekend-col' : '' }}" style="padding:0.25rem;">
                                            <select
                                                name="registros[{{ $fila['estudiante_id'] }}][{{ $d['fecha'] }}]"
                                                class="att-select"
                                                aria-label="Asistencia {{ $fila['nombre_completo'] }} día {{ $d['dia'] }}"
                                            >
                                                <option value="">—</option>
                                                <option value="presente" {{ $actual === 'presente' ? 'selected' : '' }}>P</option>
                                                <option value="falta" {{ $actual === 'falta' ? 'selected' : '' }}>F</option>
                                                <option value="atraso" {{ $actual === 'atraso' ? 'selected' : '' }}>A</option>
                                                <option value="licencia" {{ $actual === 'licencia' ? 'selected' : '' }}>L</option>
                                            </select>
                                        </td>
                                    @endforeach
                                    <td class="text-center"><strong>{{ $fila['resumen']['presentes'] }}</strong></td>
                                    <td class="text-center" style="color:var(--red-700); font-weight:700;">{{ $fila['resumen']['faltas'] }}</td>
                                    <td class="text-center" style="color:var(--amber-700); font-weight:700;">{{ $fila['resumen']['atrasos'] }}</td>
                                    <td class="text-center" style="color:var(--blue-600); font-weight:700;">{{ $fila['resumen']['licencias'] }}</td>
                                    <td class="text-center">
                                        <span class="badge {{ $fila['resumen']['en_riesgo_ausentismo'] ? 'badge-danger' : 'badge-success' }}">
                                            {{ number_format($fila['resumen']['porcentaje_asistencia'], 1) }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($matriz['dias']) + 7 }}" class="text-center" style="padding:1.5rem; color:var(--text-muted);">
                                        Agrega estudiantes en Hoja 1 para registrar asistencia.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (count($matriz['estudiantes']) > 0)
                    <div style="margin-top:1rem; display:flex; justify-content:flex-end;">
                        <button type="submit" class="btn btn-primary">
                            Guardar Planilla Mensual y Recalcular
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </section>
@endsection
