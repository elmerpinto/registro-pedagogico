@extends('layouts.app')

@section('title', 'Tablero Principal — Registro Pedagógico y Centralizador')

@section('page_heading')
    <span style="color:var(--navy-700); font-size:1.25rem;">⊞</span>
    <h1>Tablero Principal</h1>
    <span class="subtitle">Gestión institucional organizada por Cursos y Hojas</span>
@endsection

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Tablero</a>
@endsection

@section('content')
    @php
        $primerCurso = $cursos->first();
    @endphp

    <!-- Tarjeta Verde Institucional estilo SISEP con Datos Generales -->
    <section class="sisep-welcome-card">
        <div class="sisep-welcome-header" style="justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:0.5rem;">
                <span>✔</span>
                <span>BIENVENIDO AL SISTEMA DE REGISTRO PEDAGÓGICO Y CENTRALIZADOR ACADÉMICO</span>
            </div>
            <button type="button" class="btn btn-sm" style="background:rgba(255,255,255,0.2); color:#FFFFFF; border:1px solid rgba(255,255,255,0.4);" data-open-modal="modalDatosGenerales">
                ⚙ Editar Mis Datos / Institución
            </button>
        </div>
        <div class="sisep-welcome-body">
            <div class="sisep-welcome-subbar">
                <span>ⓘ</span>
                <span>Datos Generales del Docente y Unidad Educativa (aplicados a todo el registro)</span>
            </div>
            <div class="sisep-welcome-grid">
                <ul class="sisep-welcome-list">
                    <li><strong>Unidad Educativa:</strong> {{ $configInstitucional->unidad_educativa }} &bull; <strong>Distrito Educativo:</strong> {{ $configInstitucional->distrito_educativo ?: '—' }}</li>
                    <li><strong>Director(a):</strong> {{ $configInstitucional->director ?: '—' }} &bull; <strong>Docente:</strong> {{ $configInstitucional->nombre_docente }} ({{ $configInstitucional->especialidad ?: 'General' }}) &bull; <strong>Gestión:</strong> {{ $configInstitucional->gestion_actual ?? date('Y') }}</li>
                </ul>
                <img src="{{ asset('images/escudo-institucional.svg') }}" alt="Escudo Institucional" class="sisep-welcome-crest">
            </div>
        </div>
    </section>

    <!-- Bloque Azul con Acciones Rápidas estilo SISEP -->
    <section class="sisep-blue-section">
        <div class="sisep-blue-header">
            <span>⊞ Acciones Rápidas del Registro Pedagógico</span>
            <span class="sisep-header-pill">Evaluación 10 / 45 / 40 / 5 pts</span>
        </div>
        <div class="sisep-actions-grid">
            <button type="button" class="sisep-action-card" data-open-modal="modalDatosGenerales" style="text-align:left; cursor:pointer;">
                <span class="sisep-action-icon icon-indigo">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
                <div>
                    <div class="sisep-action-title">Mis Datos e Institución</div>
                    <div class="sisep-action-desc">Docente, especialidad, colegio, distrito y director</div>
                </div>
            </button>

            <button type="button" class="sisep-action-card" data-open-modal="modalNuevoCurso" style="text-align:left; cursor:pointer;">
                <span class="sisep-action-icon icon-rose">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </span>
                <div>
                    <div class="sisep-action-title">Crear Nuevo Curso (1° a 6°)</div>
                    <div class="sisep-action-desc">Año de escolaridad, paralelo y gestión</div>
                </div>
            </button>

            <a href="{{ route('cursos.index') }}" class="sisep-action-card">
                <span class="sisep-action-icon icon-blue">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                </span>
                <div>
                    <div class="sisep-action-title">Ver Todos los Cursos ({{ $kpis['total_cursos'] }})</div>
                    <div class="sisep-action-desc">Listado ordenado por año y paralelo</div>
                </div>
            </a>

            <button type="button" class="sisep-action-card" data-open-modal="modalAgentePlanificador" style="text-align:left; cursor:pointer;">
                <span class="sisep-action-icon icon-amber">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                </span>
                <div>
                    <div class="sisep-action-title">Agente Planificador (PDC)</div>
                    <div class="sisep-action-desc">Generar planificación curricular y descargar Word (.docx)</div>
                </div>
            </button>

            @if ($primerCurso)
                <a href="{{ route('cursos.asistencia', $primerCurso) }}" class="sisep-action-card">
                    <span class="sisep-action-icon icon-green">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><path d="M9 14l2 2 4-4"/></svg>
                    </span>
                    <div>
                        <div class="sisep-action-title">Registrar Asistencia</div>
                        <div class="sisep-action-desc">Control diario y % automático ({{ $primerCurso->nombre_completo }})</div>
                    </div>
                </a>

                <a href="{{ route('cursos.notas', $primerCurso) }}" class="sisep-action-card">
                    <span class="sisep-action-icon icon-cyan">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </span>
                    <div>
                        <div class="sisep-action-title">Cargar Calificaciones</div>
                        <div class="sisep-action-desc">Ser 10 • Saber 45 • Hacer 40 • Auto 5</div>
                    </div>
                </a>

                <a href="{{ route('cursos.centralizador', $primerCurso) }}" class="sisep-action-card">
                    <span class="sisep-action-icon icon-amber">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    </span>
                    <div>
                        <div class="sisep-action-title">Centralizador General</div>
                        <div class="sisep-action-desc">Consolidado automático y Top 5</div>
                    </div>
                </a>
            @endif
        </div>
    </section>

    <!-- Sección Cursos Ordenados (cada curso con sus opciones de Nómina, Asistencia, Calificaciones y Centralizador) -->
    <div class="sisep-courses-header">
        <div>
            <h2>🎓 Cursos Habilitados (Ordenados de 1° a 6° por Paralelo)</h2>
            <p>Cada curso cuenta con accesos directos a su Nómina, Asistencia, Calificaciones y Centralizador</p>
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalNuevoCurso">+ Crear Curso</button>
            <a href="{{ route('cursos.index') }}" class="btn btn-outline btn-sm">⚙ Ver Catálogo</a>
        </div>
    </div>

    <div class="sisep-courses-grid">
        @forelse ($cursos as $idx => $cursoItem)
            @php
                $res = $resumenCursos[$cursoItem->id] ?? null;
                $est = $res['estadisticas'] ?? null;
            @endphp
            <article class="sisep-course-card">
                <div class="sisep-course-top">
                    <span style="font-weight:700; color:var(--text-light); font-size:0.8rem;">Curso N° {{ $idx + 1 }}</span>
                    <span class="badge badge-info">{{ $cursoItem->estudiantes_activos_count }} Est. &bull; {{ $cursoItem->materias_activas_count }} Mat.</span>
                </div>
                <div style="font-weight:800; color:var(--navy-900); font-size:1.05rem; margin-bottom:0.2rem;">
                    {{ $cursoItem->nombre_completo }}
                </div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-bottom:0.7rem;">
                    {{ $cursoItem->codigo }} &bull; Gestión {{ $cursoItem->gestion }} &bull; Turno {{ $cursoItem->turno }}
                </div>

                @if ($est)
                    <div style="display:flex; gap:0.85rem; flex-wrap:wrap; font-size:0.78rem; padding:0.5rem 0.65rem; background:#F8FAFC; border-radius:6px; margin-bottom:0.8rem;">
                        <span>Prom: <strong>{{ $est['promedio_general_curso'] ?? 'N/D' }}</strong></span>
                        <span>Asist: <strong style="color:var(--green-700);">{{ $est['asistencia_promedio_curso'] }}%</strong></span>
                        <span>Alertas: <strong style="color:{{ $est['total_alertas'] > 0 ? 'var(--red-700)' : 'var(--green-700)' }};">{{ $est['total_alertas'] }}</strong></span>
                    </div>
                @endif

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.4rem;">
                    <a href="{{ route('cursos.nomina', $cursoItem) }}" class="btn btn-outline btn-sm">1. Nómina y Est.</a>
                    <a href="{{ route('cursos.asistencia', $cursoItem) }}" class="btn btn-outline btn-sm">2. Asistencia</a>
                    <a href="{{ route('cursos.notas', $cursoItem) }}" class="btn btn-accent btn-sm">3. Calificaciones</a>
                    <a href="{{ route('cursos.centralizador', $cursoItem) }}" class="btn btn-primary btn-sm">4. Centralizador</a>
                </div>
                <form method="POST" action="{{ route('cursos.destroy', $cursoItem) }}" onsubmit="return confirm('¿Seguro que deseas eliminar el curso {{ $cursoItem->nombre_completo }}?');" style="margin-top:0.5rem; text-align:right;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline">Eliminar curso</button>
                </form>
            </article>
        @empty
            <div class="card">
                <div class="card-body">
                    No hay cursos creados aún. Haz clic en <strong>+ Crear Curso</strong> para comenzar.
                </div>
            </div>
        @endforelse
    </div>

    <!-- Alertas Tempranas -->
    @if ($alertasDestacadas->isNotEmpty())
        <section class="card">
            <div class="card-header">
                <h3 class="card-title">Alertas Tempranas Activas (Base Agente Analista)</h3>
                <span class="badge badge-warning">{{ $kpis['total_alertas'] }} alerta(s)</span>
            </div>
            <div class="card-body">
                <div class="grid-2">
                    @foreach ($alertasDestacadas as $alerta)
                        <div style="border-left:4px solid {{ $alerta['nivel_riesgo'] === 'critico' ? 'var(--red-700)' : 'var(--amber-700)' }}; background:#F8FAFC; padding:0.7rem 0.85rem; border-radius:6px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                                <strong style="color:var(--navy-900);">{{ $alerta['nombre_completo'] }}</strong>
                                <span class="badge {{ $alerta['nivel_riesgo'] === 'critico' ? 'badge-danger' : 'badge-warning' }}">
                                    {{ $alerta['curso_nombre'] }}
                                </span>
                            </div>
                            <div style="font-size:0.78rem; color:var(--text-muted); margin-top:0.2rem;">
                                Promedio: <strong>{{ $alerta['promedio_general'] ?? 'N/D' }}</strong> &bull;
                                Asistencia: <strong>{{ $alerta['porcentaje_asistencia'] }}%</strong> &bull;
                                Faltas: <strong>{{ $alerta['faltas'] }}</strong>
                            </div>
                            <ul style="margin:0.3rem 0 0 1.1rem; padding:0; font-size:0.78rem;">
                                @foreach ($alerta['motivos'] as $motivo)
                                    <li>{{ $motivo }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Modal Crear Nuevo Curso -->
    @include('cursos.partials.modal-nuevo-curso')
@endsection
