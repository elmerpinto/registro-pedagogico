@extends('layouts.app')

@section('title', "Hoja 4: Centralizador Anual — {$curso->nombre_completo}")

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('cursos.nomina', $curso) }}">{{ $curso->nombre_completo }}</a>
    <span>/</span>
    <strong>Centralizador Anual</strong>
@endsection

@section('content')
    @include('cursos.partials.tabs')

    @php
        $fmt = fn ($val) => $val !== null ? (string) ((int) round((float) $val)) : '';
    @endphp

    <!-- Encabezado oficial del curso y datos institucionales -->
    <section class="card" style="border-left:5px solid var(--navy-900);">
        <div class="card-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
            <div>
                <div style="font-weight:800; font-size:1.05rem; color:var(--navy-900);">
                    {{ $configInstitucional->unidad_educativa }}
                </div>
                <div style="font-size:0.82rem; color:var(--text-muted); margin-top:0.2rem;">
                    <strong>Distrito Educativo:</strong> {{ $configInstitucional->distrito_educativo ?: '—' }} &bull;
                    <strong>Director(a):</strong> {{ $configInstitucional->director ?: '—' }} &bull;
                    <strong>Docente:</strong> {{ $configInstitucional->nombre_docente }} &bull;
                    <strong>Especialidad:</strong> {{ $configInstitucional->especialidad ?: ($materiaSeleccionada?->nombre ?? 'General') }}
                </div>
                <div style="font-size:0.82rem; color:var(--navy-700); margin-top:0.15rem; font-weight:600;">
                    Curso: {{ $curso->nombre_completo }} &bull; Turno {{ $curso->turno }} &bull; Gestión {{ $curso->gestion }}
                </div>
            </div>
            <div class="no-print" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                <a href="{{ route('cursos.centralizador.pdf', $curso) }}" class="btn btn-primary">
                    ⬇ Descargar PDF (Carta)
                </a>
                <button type="button" onclick="window.print()" class="btn btn-outline">
                    Imprimir
                </button>
            </div>
        </div>
    </section>

    <!-- CENTRALIZADOR ANUAL POR TRIMESTRES (1º / 2º / 3º TRIMESTRE / ANUAL / ESTADO) -->
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Centralizador Anual por Trimestres — {{ $curso->nombre_completo }}</h2>
                <div style="font-size:0.78rem; color:var(--text-muted);">
                    Valoración Cualitativa: <strong>ED</strong> (0–50 En Desarrollo) &bull; <strong>DA</strong> (51–68 Desarrollo Aceptable) &bull; <strong>DO</strong> (69–84 Desarrollo Óptimo) &bull; <strong>DP</strong> (85–100 Desarrollo Pleno)
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive-sheet">
                <table class="excel-sheet-table">
                    <thead>
                        <tr>
                            <th rowspan="2" class="sticky-col-1 text-center excel-bg-white">N°</th>
                            <th rowspan="2" class="sticky-col-2 text-center excel-bg-white">APELLIDOS Y NOMBRES</th>
                            @foreach ($centralizadorTrimestral['periodos'] as $idx => $per)
                                @php
                                    $hdrBg = match ($idx % 3) {
                                        0 => 'excel-bg-green',
                                        1 => 'excel-bg-blue',
                                        default => 'excel-bg-yellow',
                                    };
                                @endphp
                                <th colspan="4" class="text-center {{ $hdrBg }}">{{ strtoupper($per->nombre) }}</th>
                            @endforeach
                            <th colspan="2" class="text-center excel-bg-gold">ANUAL</th>
                            <th rowspan="2" class="text-center excel-bg-gold" style="min-width:78px;">
                                <div class="excel-rot-wrap"><span class="excel-rot-text">ESTADO</span></div>
                            </th>
                        </tr>
                        <tr>
                            @foreach ($centralizadorTrimestral['periodos'] as $idx => $per)
                                @php
                                    $subBg = match ($idx % 3) {
                                        0 => 'excel-bg-green',
                                        1 => 'excel-bg-blue',
                                        default => 'excel-bg-yellow',
                                    };
                                @endphp
                                <th class="text-center excel-bg-gray" style="min-width:44px;"><div class="excel-rot-wrap"><span class="excel-rot-text">EVALUACION MAESTRO</span></div></th>
                                <th class="text-center excel-bg-gray" style="min-width:44px;"><div class="excel-rot-wrap"><span class="excel-rot-text">AUTOEVALUACION</span></div></th>
                                <th class="text-center {{ $subBg }}" style="min-width:44px;"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO TRIMESTRAL</span></div></th>
                                <th class="text-center {{ $subBg }}" style="min-width:44px;"><div class="excel-rot-wrap"><span class="excel-rot-text">VALORACION CUALITATIVA</span></div></th>
                            @endforeach
                            <th class="text-center excel-bg-green" style="min-width:48px;"><div class="excel-rot-wrap"><span class="excel-rot-text">PROMEDIO TOTAL</span></div></th>
                            <th class="text-center excel-bg-blue" style="min-width:48px;"><div class="excel-rot-wrap"><span class="excel-rot-text">VALORACION CUALITATIVA</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($centralizadorTrimestral['estudiantes'] as $idx => $fila)
                            <tr>
                                <td class="sticky-col-1 text-center"><strong>{{ $idx + 1 }}</strong></td>
                                <td class="sticky-col-2"><strong>{{ strtoupper($fila['nombre_completo']) }}</strong></td>
                                @foreach ($centralizadorTrimestral['periodos'] as $pIdx => $per)
                                    @php
                                        $dp = $fila['periodos'][$per->id] ?? null;
                                        $subBg = match ($pIdx % 3) {
                                            0 => 'excel-bg-green',
                                            1 => 'excel-bg-blue',
                                            default => 'excel-bg-yellow',
                                        };
                                    @endphp
                                    <td class="text-center">{{ $fmt($dp['evaluacion_maestro'] ?? null) }}</td>
                                    <td class="text-center" style="color:#B91C1C; font-weight:600;">{{ $fmt($dp['autoevaluacion'] ?? null) }}</td>
                                    <td class="text-center {{ $subBg }}"><strong>{{ $fmt($dp['promedio_trimestral'] ?? null) }}</strong></td>
                                    <td class="text-center {{ $subBg }}"><strong>{{ $dp['valoracion_cualitativa'] ?? '' }}</strong></td>
                                @endforeach
                                <td class="text-center excel-bg-green"><strong>{{ $fmt($fila['anual']['promedio_total']) }}</strong></td>
                                <td class="text-center excel-bg-blue"><strong>{{ $fila['anual']['valoracion_cualitativa'] ?? '' }}</strong></td>
                                <td class="text-center">
                                    <strong style="font-size:0.74rem; color:{{ $fila['estado'] === 'APROBADO' ? '#0F5132' : ($fila['estado'] === 'REPROBADO' ? '#B91C1C' : '#64748B') }};">
                                        {{ $fila['estado'] }}
                                    </strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 5 + count($centralizadorTrimestral['periodos']) * 4 }}" class="text-center" style="padding:1.5rem;">
                                    No hay estudiantes registrados en este curso.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <div class="grid-2">
        <!-- Top 5 Mejores Promedios -->
        <section class="card">
            <div class="card-header">
                <h3 class="card-title">Cuadro de Honor — Top 5 Mejores Promedios</h3>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="table-responsive-sheet" style="border:none;">
                    <table class="sheet-table">
                        <thead>
                            <tr>
                                <th class="text-center">Puesto</th>
                                <th>Estudiante</th>
                                <th class="text-center">Promedio</th>
                                <th class="text-center">Asistencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($centralizador['top_5'] as $top)
                                <tr>
                                    <td class="text-center"><span class="badge badge-info">#{{ $top['puesto'] }}</span></td>
                                    <td><strong>{{ $top['nombre_completo'] }}</strong></td>
                                    <td class="text-center"><strong style="color:var(--green-700);">{{ (int) round((float) $top['promedio_general']) }}</strong></td>
                                    <td class="text-center">{{ number_format($top['porcentaje_asistencia'], 1) }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center" style="padding:1rem; color:var(--text-muted);">Aún no hay calificaciones suficientes.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Alertas de Rendimiento y Ausentismo -->
        <section class="card">
            <div class="card-header">
                <h3 class="card-title">Alertas Tempranas del Curso ({{ count($centralizador['alertas']) }})</h3>
            </div>
            <div class="card-body">
                @forelse ($centralizador['alertas'] as $alerta)
                    <div style="border-left:4px solid {{ $alerta['nivel_riesgo'] === 'critico' ? 'var(--red-700)' : 'var(--amber-700)' }}; background:#F8FAFC; padding:0.7rem 0.85rem; border-radius:6px; margin-bottom:0.65rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <strong>{{ $alerta['nombre_completo'] }}</strong>
                            <span class="badge {{ $alerta['nivel_riesgo'] === 'critico' ? 'badge-danger' : 'badge-warning' }}">
                                Riesgo {{ ucfirst($alerta['nivel_riesgo']) }}
                            </span>
                        </div>
                        <ul style="margin:0.3rem 0 0 1.1rem; padding:0; font-size:0.8rem; color:var(--text-muted);">
                            @foreach ($alerta['motivos'] as $motivo)
                                <li>{{ $motivo }}</li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p style="color:var(--green-700); font-weight:600; margin:0;">
                        No se detectaron alertas de bajo rendimiento ni ausentismo en este curso.
                    </p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
