<!-- Modal para Crear Nuevo Curso (captura automáticamente Unidad Educativa y Especialidad de Datos Generales) -->
<div class="modal-backdrop" id="modalNuevoCurso" role="dialog" aria-modal="true" aria-labelledby="tituloModalCurso">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="tituloModalCurso">+ Crear Nuevo Curso</h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="{{ route('cursos.store') }}">
            @csrf
            <div class="modal-body">
                <div style="background:var(--green-50); border:1px solid var(--green-border); border-radius:6px; padding:0.65rem 0.85rem; margin-bottom:0.95rem; font-size:0.8rem; color:#0F5132;">
                    <div><strong>Unidad Educativa:</strong> {{ $configInstitucional->unidad_educativa }}</div>
                    <div><strong>Área / Especialidad del Docente:</strong> {{ $configInstitucional->especialidad ?: 'General' }}</div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="mc_anio">Año de Escolaridad (1° a 6°) *</label>
                        <select id="mc_anio" name="anio_escolaridad" class="form-control" required>
                            @foreach ($aniosEscolaridad as $num => $etiqueta)
                                <option value="{{ $num }}" {{ (int) old('anio_escolaridad', 1) === $num ? 'selected' : '' }}>
                                    {{ $etiqueta }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mc_paralelo">Paralelo *</label>
                        <select id="mc_paralelo" name="paralelo" class="form-control" required>
                            @foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $par)
                                <option value="{{ $par }}" {{ old('paralelo', 'A') === $par ? 'selected' : '' }}>
                                    Paralelo "{{ $par }}"
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mc_gestion">Gestión *</label>
                        <input id="mc_gestion" name="gestion" type="number" class="form-control" min="2020" max="2099" value="{{ old('gestion', $configInstitucional->gestion_actual ?? date('Y')) }}" required>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="mc_turno">Turno</label>
                        <select id="mc_turno" name="turno" class="form-control">
                            <option value="Mañana">Mañana</option>
                            <option value="Tarde">Tarde</option>
                            <option value="Noche">Noche</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mc_aprob">Nota mínima de aprobación</label>
                        <input id="mc_aprob" name="nota_aprobacion" type="number" step="1" min="1" max="100" class="form-control" value="{{ old('nota_aprobacion', 51) }}">
                    </div>
                    <div class="form-group">
                        <label for="mc_asist">Asistencia mínima (%)</label>
                        <input id="mc_asist" name="umbral_asistencia_minima" type="number" step="1" min="1" max="100" class="form-control" value="{{ old('umbral_asistencia_minima', 80) }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal>Cancelar</button>
                <button type="submit" class="btn btn-primary">Crear Curso</button>
            </div>
        </form>
    </div>
</div>
