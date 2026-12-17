@extends('layouts.app')

@section('title', "Hoja 1: Nómina — {$curso->nombre_completo}")

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}">Inicio</a>
    <span>/</span>
    <a href="{{ route('cursos.index') }}">Cursos</a>
    <span>/</span>
    <strong>{{ $curso->nombre_completo }} — Curso y Nómina</strong>
@endsection

@section('content')
    @include('cursos.partials.tabs')

    <!-- Encabezado con Datos de Unidad Educativa -->
    <section class="banner-institucional">
        <div>
            <h3>{{ $configInstitucional->unidad_educativa }}</h3>
            <p>
                <strong>Docente:</strong> {{ $configInstitucional->nombre_docente }} ({{ $configInstitucional->especialidad ?: 'General' }}) &bull;
                <strong>Distrito:</strong> {{ $configInstitucional->distrito_educativo ?: '—' }} &bull;
                <strong>Director(a):</strong> {{ $configInstitucional->director ?: '—' }}
            </p>
        </div>
        <button type="button" class="btn btn-success btn-sm" data-open-modal="modalNuevoEstudiante">
            + Registrar Estudiante
        </button>
    </section>

    <!-- Resumen del curso -->
    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Estudiantes Matriculados</div>
            <div class="kpi-value">{{ $curso->estudiantes->count() }}</div>
            <div class="kpi-meta">Ordenados alfabéticamente por apellido</div>
        </div>
        <div class="kpi-card accent-blue">
            <div class="kpi-label">Área / Especialidad</div>
            <div class="kpi-value" style="font-size:1.1rem; margin-top:0.45rem;">{{ $configInstitucional->especialidad ?: ($curso->materias->first()?->nombre ?? 'General') }}</div>
            <div class="kpi-meta">Ponderación 10 / 45 / 40 / 5 pts</div>
        </div>
        <div class="kpi-card accent-green">
            <div class="kpi-label">Trimestres Habilitados</div>
            <div class="kpi-value">3 Trimestres</div>
            <div class="kpi-meta">Gestión {{ $curso->gestion }} &bull; {{ $curso->turno }}</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Accesos del Curso</div>
            <div style="display:flex; gap:0.35rem; flex-wrap:wrap; margin-top:0.4rem;">
                <a href="{{ route('cursos.asistencia', $curso) }}" class="btn btn-outline btn-sm">Asistencia</a>
                <a href="{{ route('cursos.notas', $curso) }}" class="btn btn-accent btn-sm">Calificaciones</a>
                <a href="{{ route('cursos.centralizador', $curso) }}" class="btn btn-primary btn-sm">Centralizador</a>
            </div>
        </div>
    </section>

    <div class="grid-2" style="grid-template-columns: 1.65fr 1fr;">
        <!-- Nómina de Estudiantes (Ordenada alfabéticamente por Apellidos) -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Nómina de Estudiantes — Orden Alfabético por Apellido ({{ $curso->estudiantes->count() }})</h2>
                <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalNuevoEstudiante">+ Registrar Estudiante</button>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="table-responsive-sheet" style="border:none;">
                    <table class="sheet-table">
                        <thead>
                            <tr>
                                <th class="text-center">N°</th>
                                <th>Apellidos</th>
                                <th>Nombres</th>
                                <th>RUDE</th>
                                <th class="text-center">Gén.</th>
                                <th>Tel. Tutor</th>
                                <th>Dirección</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($curso->estudiantes as $idx => $est)
                                <tr>
                                    <td class="text-center"><strong>{{ $idx + 1 }}</strong></td>
                                    <td><strong>{{ $est->apellidos }}</strong></td>
                                    <td>{{ $est->nombres }}</td>
                                    <td><code>{{ $est->codigo_rude ?? '—' }}</code></td>
                                    <td class="text-center">{{ $est->genero ?? '—' }}</td>
                                    <td>{{ $est->telefono_apoderado ?? '—' }}</td>
                                    <td style="font-size:0.78rem; color:var(--text-muted);">{{ $est->direccion ?? '—' }}</td>
                                    <td class="text-right">
                                        <div style="display:inline-flex; gap:0.3rem; flex-wrap:nowrap;">
                                            <button
                                                type="button"
                                                class="btn btn-outline btn-sm"
                                                data-edit-student
                                                data-action="{{ route('cursos.estudiantes.update', [$curso, $est]) }}"
                                                data-apellidos="{{ $est->apellidos }}"
                                                data-nombres="{{ $est->nombres }}"
                                                data-rude="{{ $est->codigo_rude }}"
                                                data-genero="{{ $est->genero }}"
                                                data-telefono="{{ $est->telefono_apoderado }}"
                                                data-direccion="{{ $est->direccion }}"
                                            >
                                                Editar
                                            </button>
                                            <form method="POST" action="{{ route('cursos.estudiantes.destroy', [$curso, $est]) }}" onsubmit="return confirm('¿Eliminar a {{ $est->nombre_completo }} del curso?');" style="margin:0;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger-outline">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center" style="padding:1.5rem; color:var(--text-muted);">
                                        No hay estudiantes registrados en este curso. Usa el formulario o el botón "+ Registrar Estudiante".
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Alta Rápida de Estudiante -->
        <div>
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title">Registrar Estudiante al Curso</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('cursos.estudiantes.store', $curso) }}">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="est_apellidos">Apellidos *</label>
                                <input id="est_apellidos" name="apellidos" type="text" class="form-control" placeholder="ej. Pérez Mamani" value="{{ old('apellidos') }}" required>
                            </div>
                            <div class="form-group">
                                <label for="est_nombres">Nombres *</label>
                                <input id="est_nombres" name="nombres" type="text" class="form-control" placeholder="ej. Juan Carlos" value="{{ old('nombres') }}" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="est_rude">Código RUDE (opcional)</label>
                                <input id="est_rude" name="codigo_rude" type="text" class="form-control" placeholder="Opcional" value="{{ old('codigo_rude') }}">
                            </div>
                            <div class="form-group">
                                <label for="est_genero">Género (opcional)</label>
                                <select id="est_genero" name="genero" class="form-control">
                                    <option value="">Sin especificar</option>
                                    <option value="F">Femenino (F)</option>
                                    <option value="M">Masculino (M)</option>
                                    <option value="O">Otro (O)</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="est_tel">Teléfono del Tutor (opcional)</label>
                            <input id="est_tel" name="telefono_apoderado" type="text" class="form-control" placeholder="ej. 71234567" value="{{ old('telefono_apoderado') }}">
                        </div>
                        <div class="form-group">
                            <label for="est_dir">Dirección (opcional)</label>
                            <input id="est_dir" name="direccion" type="text" class="form-control" placeholder="ej. Barrio Central #45" value="{{ old('direccion') }}">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Registrar y Ordenar Alfabéticamente</button>
                    </form>
                </div>
            </section>
        </div>
    </div>

    <!-- Modal Registrar Estudiante -->
    <div class="modal-backdrop" id="modalNuevoEstudiante" role="dialog" aria-modal="true" aria-labelledby="tituloModalEst">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 id="tituloModalEst">+ Registrar Estudiante en {{ $curso->nombre_completo }}</h3>
                <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar">&times;</button>
            </div>
            <form method="POST" action="{{ route('cursos.estudiantes.store', $curso) }}">
                @csrf
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="m_est_apellidos">Apellidos *</label>
                            <input id="m_est_apellidos" name="apellidos" type="text" class="form-control" placeholder="ej. Quispe Flores" required>
                        </div>
                        <div class="form-group">
                            <label for="m_est_nombres">Nombres *</label>
                            <input id="m_est_nombres" name="nombres" type="text" class="form-control" placeholder="ej. María Elena" required>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="m_est_rude">Código RUDE (opcional)</label>
                            <input id="m_est_rude" name="codigo_rude" type="text" class="form-control" placeholder="Opcional">
                        </div>
                        <div class="form-group">
                            <label for="m_est_genero">Género (opcional)</label>
                            <select id="m_est_genero" name="genero" class="form-control">
                                <option value="">Sin especificar</option>
                                <option value="F">Femenino (F)</option>
                                <option value="M">Masculino (M)</option>
                                <option value="O">Otro (O)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="m_est_tel">Teléfono de Tutor (opcional)</label>
                            <input id="m_est_tel" name="telefono_apoderado" type="text" class="form-control" placeholder="Opcional">
                        </div>
                        <div class="form-group">
                            <label for="m_est_dir">Dirección (opcional)</label>
                            <input id="m_est_dir" name="direccion" type="text" class="form-control" placeholder="Opcional">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Estudiante</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Editar Estudiante -->
    <div class="modal-backdrop" id="modalEditarEstudiante" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditEst">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 id="tituloModalEditEst">✎ Editar Estudiante</h3>
                <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar">&times;</button>
            </div>
            <form id="formEditarEstudiante" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="edit_est_apellidos">Apellidos *</label>
                            <input id="edit_est_apellidos" name="apellidos" type="text" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_est_nombres">Nombres *</label>
                            <input id="edit_est_nombres" name="nombres" type="text" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="edit_est_rude">Código RUDE (opcional)</label>
                            <input id="edit_est_rude" name="codigo_rude" type="text" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="edit_est_genero">Género (opcional)</label>
                            <select id="edit_est_genero" name="genero" class="form-control">
                                <option value="">Sin especificar</option>
                                <option value="F">Femenino (F)</option>
                                <option value="M">Masculino (M)</option>
                                <option value="O">Otro (O)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="edit_est_tel">Teléfono de Tutor (opcional)</label>
                            <input id="edit_est_tel" name="telefono_apoderado" type="text" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="edit_est_dir">Dirección (opcional)</label>
                            <input id="edit_est_dir" name="direccion" type="text" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-close-modal>Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
@endsection
