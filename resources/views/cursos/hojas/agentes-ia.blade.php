@extends('layouts.app')

@section('title', "Hoja 5: Agente Planificador (PDC) — {$curso->nombre_completo}")

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('cursos.nomina', $curso) }}">{{ $curso->nombre_completo }}</a>
    <span>/</span>
    <strong>Agente Planificador (PDC)</strong>
@endsection

@section('content')
    @include('cursos.partials.tabs')

    <section class="banner-institucional">
        <div>
            <h3>Agente Planificador Curricular (PDC)</h3>
            <p>
                Genera Planificaciones de Desarrollo Curricular (Resolución 01/2026) para <strong>{{ $curso->nombre_completo }}</strong> en el área de <strong>{{ $configInstitucional->especialidad ?: 'tu especialidad' }}</strong> y descárgalas en formato Word (<code>.docx</code>) Tamaño Carta.
            </p>
        </div>
        <button type="button" class="btn btn-primary" data-open-modal="modalAgentePlanificador">
            + Crear Planificación (PDC)
        </button>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Planificaciones Generadas ({{ $planificaciones->count() }})</h2>
            <a href="{{ route('agentes.planificador.index') }}" class="btn btn-outline btn-sm">Ver Vista Completa</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive-sheet" style="border:none;">
                <table class="sheet-table">
                    <thead>
                        <tr>
                            <th class="text-center">PDC N°</th>
                            <th>Año de Escolaridad</th>
                            <th>Especialidad / Área</th>
                            <th>Trimestre</th>
                            <th>Fecha</th>
                            <th>Contenidos</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($planificaciones as $plan)
                            <tr>
                                <td class="text-center"><strong>{{ $plan->numero_pdc ?: '—' }}</strong></td>
                                <td><span class="badge badge-info">{{ $plan->anio_escolaridad }}</span></td>
                                <td><strong>{{ $plan->especialidad }}</strong></td>
                                <td>{{ $plan->trimestre ?: '—' }}</td>
                                <td>{{ $plan->fecha }}</td>
                                <td style="max-width:260px; font-size:0.78rem; color:var(--text-muted);">{{ \Illuminate\Support\Str::limit($plan->contenidos, 95) }}</td>
                                <td class="text-right">
                                    <div style="display:inline-flex; gap:0.35rem; flex-wrap:nowrap;">
                                        <a href="{{ route('agentes.planificador.index', ['ver' => $plan->id]) }}" class="btn btn-outline btn-sm">Ver</a>
                                        <a href="{{ route('agentes.planificador.docx', $plan) }}" class="btn btn-primary btn-sm">⬇ Word (.docx)</a>
                                        <form method="POST" action="{{ route('agentes.planificador.destroy', $plan) }}" onsubmit="return confirm('¿Eliminar esta planificación?');" style="margin:0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-outline">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center" style="padding:1.5rem; color:var(--text-muted);">
                                    Aún no hay planificaciones creadas. Haz clic en <strong>+ Crear Planificación (PDC)</strong> para generar la primera.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
