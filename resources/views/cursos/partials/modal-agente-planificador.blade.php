<!-- Modal del Agente Planificador (PDC Resolución 01/2026 + Word .docx) -->
<div class="modal-backdrop" id="modalAgentePlanificador" role="dialog" aria-modal="true" aria-labelledby="tituloModalPlanificador">
    <div class="modal-dialog" style="max-width:680px;">
        <div class="modal-header">
            <h3 id="tituloModalPlanificador">🤖 Agente Planificador — Generar PDC (Word .docx)</h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="{{ route('agentes.planificador.generar') }}">
            @csrf
            @if (isset($curso))
                <input type="hidden" name="curso_id" value="{{ $curso->id }}">
            @endif

            <div class="modal-body">
                <div style="background:var(--green-50); border:1px solid var(--green-border); border-radius:6px; padding:0.65rem 0.85rem; margin-bottom:0.95rem; font-size:0.8rem; color:#0F5132;">
                    <strong>Datos capturados automáticamente:</strong>
                    {{ $configInstitucional->unidad_educativa }}
                    @if ($configInstitucional->distrito_educativo)
                        &bull; {{ $configInstitucional->distrito_educativo }}
                    @endif
                    &bull; Maestra/o: <strong>{{ $configInstitucional->nombre_docente }}</strong>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="pdc_especialidad">Especialidad / Área *</label>
                        <input
                            id="pdc_especialidad"
                            name="especialidad"
                            type="text"
                            class="form-control"
                            placeholder="ej. Comunicación y lenguajes: Lengua Extranjera o Matemática"
                            value="{{ old('especialidad', $configInstitucional->especialidad ?: 'Matemática') }}"
                            required
                        >
                    </div>
                    <div class="form-group">
                        <label for="pdc_anio">Año de Escolaridad *</label>
                        <select id="pdc_anio" name="anio_escolaridad" class="form-control" required>
                            @foreach (\App\Models\Curso::ANIOS_ESCOLARIDAD as $num => $etiqueta)
                                @php
                                    $sel = isset($curso) ? ((int) $curso->anio_escolaridad === $num) : ($num === 2);
                                @endphp
                                <option value="{{ $etiqueta }}" {{ $sel ? 'selected' : '' }}>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="pdc_fecha">Fecha *</label>
                        <input
                            id="pdc_fecha"
                            name="fecha"
                            type="text"
                            class="form-control"
                            placeholder="ej. {{ now()->format('d/m/Y') }} o Del 02 al 30 de Marzo de 2026"
                            value="{{ old('fecha', now()->format('d/m/Y')) }}"
                            required
                        >
                    </div>
                    <div class="form-group">
                        <label for="pdc_trimestre">Trimestre</label>
                        <select id="pdc_trimestre" name="trimestre" class="form-control">
                            <option value="Primer Trimestre">Primer Trimestre</option>
                            <option value="Segundo Trimestre">Segundo Trimestre</option>
                            <option value="Tercer Trimestre">Tercer Trimestre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="pdc_numero">N° de PDC</label>
                        <input id="pdc_numero" name="numero_pdc" type="text" class="form-control" placeholder="ej. 1" value="{{ old('numero_pdc', '1') }}">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0.4rem;">
                    <label for="pdc_contenidos">Contenidos a desarrollar * (uno por línea o separados por coma)</label>
                    <textarea
                        id="pdc_contenidos"
                        name="contenidos"
                        rows="4"
                        class="form-control"
                        placeholder="ej.&#10;Present Simple (Affirmative, Negative and Interrogative)&#10;Daily Routines and Time Expressions&#10;Professions and Occupations Vocabulary"
                        required
                    >{{ old('contenidos') }}</textarea>
                </div>
                <div style="font-size:0.76rem; color:var(--text-muted);">
                    Genera automáticamente el Plan de Desarrollo Curricular (Resolución 01/2026) con carga de 8 periodos (Práctica, Teoría, Valoración y Producción) y archivo Word (.docx) Tamaño Carta Vertical.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal>Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar Planificación (PDC)</button>
            </div>
        </form>
    </div>
</div>
