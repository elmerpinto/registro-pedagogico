@extends('layouts.app')

@section('title', 'Agente Planificador (PDC) — Word .docx')

@section('page_heading')
    <span style="color:var(--navy-700); font-size:1.25rem;">🤖</span>
    <h1>Agente Planificador Curricular (PDC)</h1>
    <span class="subtitle">Generación automática bajo Resolución 01/2026 en Word (.docx) Tamaño Carta</span>
@endsection

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <strong>Agente Planificador</strong>
@endsection

@section('content')
    <section class="banner-institucional">
        <div>
            <h3>Agente Planificador Activo</h3>
            <p>
                Crea Planificaciones de Desarrollo Curricular (PDC) para cualquier especialidad y año de escolaridad usando tus datos institucionales y descárgalas listas para imprimir en Word (<code>.docx</code>).
            </p>
        </div>
        <button type="button" class="btn btn-primary" data-open-modal="modalAgentePlanificador">
            + Nueva Planificación (PDC)
        </button>
    </section>

    <div class="grid-2" style="grid-template-columns: 1fr 2fr;">
        <!-- Historial de planificaciones -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Mis Planificaciones ({{ $planificaciones->count() }})</h2>
            </div>
            <div class="card-body">
                @forelse ($planificaciones as $plan)
                    <div style="border:1px solid {{ $seleccionada?->id === $plan->id ? 'var(--navy-700)' : 'var(--border)' }}; background:{{ $seleccionada?->id === $plan->id ? '#F8FAFC' : '#FFFFFF' }}; border-radius:8px; padding:0.75rem; margin-bottom:0.7rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.4rem;">
                            <strong style="color:var(--navy-900);">PDC Nº {{ $plan->numero_pdc ?: '—' }}</strong>
                            <span class="badge badge-info">{{ $plan->anio_escolaridad }}</span>
                        </div>
                        <div style="font-size:0.8rem; color:var(--text-muted); margin:0.25rem 0;">
                            <strong>{{ $plan->especialidad }}</strong> &bull; {{ $plan->fecha }}
                        </div>
                        <div style="font-size:0.76rem; color:var(--text-light); margin-bottom:0.55rem;">
                            {{ \Illuminate\Support\Str::limit($plan->contenidos, 90) }}
                        </div>
                        <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                            <a href="{{ route('agentes.planificador.index', ['ver' => $plan->id]) }}" class="btn btn-outline btn-sm">Ver</a>
                            <a href="{{ route('agentes.planificador.docx', $plan) }}" class="btn btn-primary btn-sm">⬇ Word (.docx)</a>
                            <form method="POST" action="{{ route('agentes.planificador.destroy', $plan) }}" onsubmit="return confirm('¿Eliminar esta planificación?');" style="margin:0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger-outline">Eliminar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p style="color:var(--text-muted); font-size:0.85rem;">
                        Aún no generaste ninguna planificación. Haz clic en <strong>+ Nueva Planificación (PDC)</strong> para crear la primera.
                    </p>
                @endforelse
            </div>
        </section>

        <!-- Vista Previa del PDC seleccionado -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">
                    @if ($seleccionada)
                        Vista Previa: PLAN DE DESARROLLO CURRICULAR Nº {{ $seleccionada->numero_pdc ?: '___' }}
                    @else
                        Vista Previa del PDC
                    @endif
                </h2>
                @if ($seleccionada)
                    <a href="{{ route('agentes.planificador.docx', $seleccionada) }}" class="btn btn-success btn-sm">
                        ⬇ Descargar Word (.docx) Carta
                    </a>
                @endif
            </div>
            <div class="card-body">
                @if ($seleccionada)
                    @php
                        $p = $seleccionada->payload_json;
                        $ref = $p['datos_referenciales'] ?? [];
                        $fila = $p['filas'][0] ?? [];
                        $mom = $fila['momentos'] ?? [];
                        $crit = $fila['criterios'] ?? [];
                    @endphp

                    <h4 style="margin:0 0 0.6rem; color:var(--navy-900);">Datos referenciales</h4>
                    <div class="table-responsive-sheet" style="margin-bottom:1rem;">
                        <table class="sheet-table">
                            <tbody>
                                <tr><th style="width:210px; background:#F1F5F9; color:#0F172A;">Distrito educativo</th><td>{{ $ref['distrito_educativo'] ?? '' }}</td></tr>
                                <tr><th style="background:#F1F5F9; color:#0F172A;">Unidad educativa</th><td>{{ $ref['unidad_educativa'] ?? '' }}</td></tr>
                                <tr><th style="background:#F1F5F9; color:#0F172A;">Año de escolaridad</th><td>{{ $ref['anio_escolaridad'] ?? '' }}</td></tr>
                                <tr><th style="background:#F1F5F9; color:#0F172A;">Nivel</th><td>{{ $ref['nivel'] ?? '' }}</td></tr>
                                <tr><th style="background:#F1F5F9; color:#0F172A;">Maestra/o</th><td>{{ $ref['maestra_o'] ?? '' }}</td></tr>
                                <tr><th style="background:#F1F5F9; color:#0F172A;">Área / Especialidad</th><td>{{ $ref['area'] ?? '' }}</td></tr>
                                <tr><th style="background:#F1F5F9; color:#0F172A;">Trimestre</th><td>{{ $ref['trimestre'] ?? '' }}</td></tr>
                                <tr><th style="background:#F1F5F9; color:#0F172A;">Fecha</th><td>{{ $ref['fecha'] ?? '' }}</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <h4 style="margin:0 0 0.4rem; color:var(--navy-900);">Desarrollo — Objetivo holístico de nivel</h4>
                    <p style="font-size:0.85rem; text-align:justify; background:#F8FAFC; padding:0.75rem; border-radius:6px; border:1px solid var(--border); margin-top:0;">
                        {{ $p['objetivo_holistico'] ?? '' }}
                    </p>

                    <div class="table-responsive-sheet">
                        <table class="sheet-table">
                            <thead>
                                <tr>
                                    <th style="background:#D9E2F3; color:#0F172A;">Objetivo de aprendizaje</th>
                                    <th style="background:#D9E2F3; color:#0F172A;">Contenidos</th>
                                    <th style="background:#D9E2F3; color:#0F172A;">Momentos del proceso formativo</th>
                                    <th style="background:#D9E2F3; color:#0F172A;">Recursos</th>
                                    <th style="background:#D9E2F3; color:#0F172A;">Criterios de evaluación</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="vertical-align:top;">{{ $fila['objetivo_aprendizaje'] ?? '' }}</td>
                                    <td style="vertical-align:top;">
                                        <ul style="margin:0; padding-left:1rem;">
                                            @foreach ($fila['contenidos'] ?? [] as $cont)
                                                <li>{{ $cont }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td style="vertical-align:top;">
                                        @foreach (['practica' => 'Práctica', 'teoria' => 'Teoría', 'valoracion' => 'Valoración', 'produccion' => 'Producción'] as $k => $lbl)
                                            @if (! empty($mom[$k]))
                                                <div style="margin-bottom:0.55rem;">
                                                    <strong>{{ $lbl }} ({{ $mom[$k]['periodos'] ?? '2 periodos' }}):</strong>
                                                    {{ $mom[$k]['texto'] ?? '' }}
                                                </div>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td style="vertical-align:top;">
                                        <ul style="margin:0; padding-left:1rem;">
                                            @foreach ($fila['recursos'] ?? [] as $rec)
                                                <li>{{ $rec }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td style="vertical-align:top;">
                                        <div style="margin-bottom:0.45rem;"><strong>SER:</strong> {{ $crit['ser'] ?? '' }}</div>
                                        <div style="margin-bottom:0.45rem;"><strong>SABER:</strong> {{ $crit['saber'] ?? '' }}</div>
                                        <div><strong>HACER:</strong> {{ $crit['hacer'] ?? '' }}</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="text-align:center; padding:2rem; color:var(--text-muted);">
                        <p>Haz clic en <strong>+ Nueva Planificación (PDC)</strong> para ingresar los contenidos, especialidad, fecha y año de escolaridad.</p>
                        <button type="button" class="btn btn-primary" data-open-modal="modalAgentePlanificador">
                            Abrir Agente Planificador
                        </button>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
