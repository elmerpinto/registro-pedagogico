@extends('layouts.app')

@section('title', 'Cursos Habilitados — Registro Pedagógico')

@section('page_heading')
    <span style="color:var(--navy-700); font-size:1.25rem;">🎓</span>
    <h1>Cursos Habilitados</h1>
    <span class="subtitle">Ordenados por Año de Escolaridad (1° a 6°) y Paralelo</span>
@endsection

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <strong>Cursos Habilitados</strong>
@endsection

@section('content')
    <div style="display:flex; justify-content:flex-end; margin-bottom:1rem;">
        <button type="button" class="btn btn-primary" data-open-modal="modalNuevoCurso">+ Crear Nuevo Curso</button>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Listado Ordenado de Cursos ({{ $cursos->count() }})</h2>
            <span class="badge badge-info">Gestión {{ $configInstitucional->gestion_actual ?? date('Y') }}</span>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive-sheet" style="border:none;">
                <table class="sheet-table">
                    <thead>
                        <tr>
                            <th class="text-center">#</th>
                            <th>Año de Escolaridad</th>
                            <th>Paralelo</th>
                            <th>Gestión / Turno</th>
                            <th class="text-center">Estudiantes</th>
                            <th>Área / Especialidad</th>
                            <th class="text-right">Opciones del Curso</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cursos as $idx => $cursoItem)
                            <tr>
                                <td class="text-center"><strong>{{ $idx + 1 }}</strong></td>
                                <td>
                                    <strong>{{ $cursoItem->nombre }}</strong>
                                    <div style="font-size:0.74rem; color:var(--text-light);">{{ $cursoItem->codigo }} &bull; {{ $cursoItem->nivel }}</div>
                                </td>
                                <td><span class="badge badge-info">"{{ $cursoItem->paralelo }}"</span></td>
                                <td>{{ $cursoItem->gestion }} &bull; {{ $cursoItem->turno }}</td>
                                <td class="text-center"><strong>{{ $cursoItem->estudiantes_activos_count }}</strong></td>
                                <td>{{ $cursoItem->materias->first()?->nombre ?? ($configInstitucional->especialidad ?: 'General') }}</td>
                                <td class="text-right">
                                    <div style="display:inline-flex; gap:0.35rem; flex-wrap:wrap; justify-content:flex-end;">
                                        <a href="{{ route('cursos.nomina', $cursoItem) }}" class="btn btn-outline btn-sm">Nómina</a>
                                        <a href="{{ route('cursos.asistencia', $cursoItem) }}" class="btn btn-outline btn-sm">Asistencia</a>
                                        <a href="{{ route('cursos.notas', $cursoItem) }}" class="btn btn-accent btn-sm">Calificaciones</a>
                                        <a href="{{ route('cursos.centralizador', $cursoItem) }}" class="btn btn-primary btn-sm">Centralizador</a>
                                        <form method="POST" action="{{ route('cursos.destroy', $cursoItem) }}" onsubmit="return confirm('¿Seguro que deseas eliminar el curso {{ $cursoItem->nombre_completo }} y todos sus registros?');" style="margin:0;">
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
                                    No hay cursos registrados aún. Haz clic en "+ Crear Nuevo Curso".
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @include('cursos.partials.modal-nuevo-curso')
@endsection
