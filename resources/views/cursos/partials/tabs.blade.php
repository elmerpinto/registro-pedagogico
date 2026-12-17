<div class="page-header no-print" style="margin-bottom:0.85rem;">
    <div>
        <h1 class="page-title">{{ $curso->nombre_completo }} <span class="badge badge-info" style="vertical-align:middle;">{{ $curso->codigo }}</span></h1>
        <p class="page-subtitle">
            {{ $curso->nivel }} &bull; Gestión {{ $curso->gestion }} &bull; Turno {{ $curso->turno }} &bull;
            Área: <strong>{{ $configInstitucional->especialidad ?: ($curso->materias()->first()?->nombre ?? 'General') }}</strong>
        </p>
    </div>
</div>

<!-- Navegación modular tipo Hojas / Pestañas -->
<div class="sheet-tabs-wrap no-print">
    <nav class="sheet-tabs" aria-label="Hojas del curso">
        <a href="{{ route('cursos.nomina', $curso) }}" class="sheet-tab {{ $activeTab === 'nomina' ? 'active' : '' }}">
            <span>Hoja 1: Curso y Nómina</span>
        </a>
        <a href="{{ route('cursos.asistencia', $curso) }}" class="sheet-tab {{ $activeTab === 'asistencia' ? 'active' : '' }}">
            <span>Hoja 2: Asistencia Mensual</span>
        </a>
        <a href="{{ route('cursos.notas', $curso) }}" class="sheet-tab {{ $activeTab === 'notas' ? 'active' : '' }}">
            <span>Hoja 3: Calificaciones (Trimestres)</span>
        </a>
        <a href="{{ route('cursos.centralizador', $curso) }}" class="sheet-tab {{ $activeTab === 'centralizador' ? 'active' : '' }}">
            <span>Hoja 4: Centralizador Anual</span>
        </a>
        <a href="{{ route('cursos.agentes', $curso) }}" class="sheet-tab {{ $activeTab === 'agentes' ? 'active' : '' }}">
            <span>Hoja 5: Agente Planificador (PDC)</span>
        </a>
    </nav>
</div>
