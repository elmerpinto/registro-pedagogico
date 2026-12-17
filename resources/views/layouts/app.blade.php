<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Registro Pedagógico y Centralizador Académico')</title>
    <link rel="stylesheet" href="{{ asset('css/institucional.css') }}">
</head>
<body>
<div class="app-shell">
    <!-- Barra superior azul marino estilo SISEP -->
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="menu-toggle-btn" id="sidebarToggle" aria-label="Abrir menú lateral">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <a href="{{ route('dashboard') }}" class="brand-inline">
                <img src="{{ asset('images/escudo-institucional.svg') }}" alt="Escudo" class="brand-crest-sm">
                <span class="brand-text-wrap">
                    <span class="brand-name">{{ $configInstitucional->unidad_educativa ?: 'Registro Pedagógico & Centralizador' }}</span>
                    <span class="brand-sub">
                        {{ $configInstitucional->distrito_educativo ? $configInstitucional->distrito_educativo . ' • ' : '' }}Gestión {{ $configInstitucional->gestion_actual ?? date('Y') }}
                    </span>
                </span>
            </a>
        </div>

        <div class="topbar-right">
            @auth
                <button type="button" class="btn-logout" data-open-modal="modalDatosGenerales" title="Configurar datos del docente y unidad educativa">
                    ⚙ Mis Datos
                </button>
                <div class="topbar-user-info">
                    <span class="topbar-avatar">{{ strtoupper(substr($configInstitucional->nombre_docente ?: auth()->user()->name, 0, 1)) }}</span>
                    <div class="topbar-user-text">
                        <span class="topbar-user-name">{{ $configInstitucional->nombre_docente ?: auth()->user()->name }}</span>
                        <span class="topbar-user-role">{{ $configInstitucional->especialidad ?: auth()->user()->role_label }}</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <span>Salir</span>
                    </button>
                </form>
            @endauth
        </div>
    </header>

    <div class="app-body">
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- Barra lateral oscura estilo SISEP -->
        <aside class="sidebar" id="appSidebar">
            @auth
                <div class="sidebar-profile">
                    <div class="sidebar-avatar">
                        {{ strtoupper(substr($configInstitucional->nombre_docente ?: auth()->user()->name, 0, 1)) }}
                    </div>
                    <div style="min-width:0;">
                        <div class="sidebar-greeting" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            {{ $configInstitucional->nombre_docente ?: auth()->user()->name }}
                        </div>
                        <div class="sidebar-role" style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            {{ $configInstitucional->especialidad ?: auth()->user()->role_label }}
                        </div>
                    </div>
                </div>
            @endauth

            <nav class="sidebar-nav" aria-label="Menú principal">
                <div class="sidebar-section-title">Tablero Principal</div>
                <a href="{{ route('dashboard') }}" class="nav-link-side {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <span class="nav-icon-dot nav-icon-blue">⌂</span>
                        <span>Inicio</span>
                    </span>
                </a>
                <a href="{{ route('cursos.index') }}" class="nav-link-side {{ request()->routeIs('cursos.index') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <span class="nav-icon-dot nav-icon-teal">▤</span>
                        <span>Cursos Habilitados</span>
                    </span>
                    <span class="nav-link-code">{{ $cursosSidebar->count() }}</span>
                </a>
                <button type="button" class="nav-link-side" data-open-modal="modalDatosGenerales" style="width:100%; border:none; background:transparent; cursor:pointer; text-align:left;">
                    <span class="nav-link-left">
                        <span class="nav-icon-dot nav-icon-indigo">⚙</span>
                        <span>Datos Institucionales</span>
                    </span>
                </button>
                <a href="{{ route('agentes.planificador.index') }}" class="nav-link-side {{ request()->routeIs('agentes.planificador.*') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <span class="nav-icon-dot nav-icon-blue">🤖</span>
                        <span>Agente Planificador</span>
                    </span>
                    <span class="nav-link-code">PDC</span>
                </a>

                <div class="sidebar-section-title">Cursos Ordenados ({{ $cursosSidebar->count() }})</div>
                @forelse ($cursosSidebar as $cursoItem)
                    @php
                        $isCurrentCurso = isset($curso) && $curso->id === $cursoItem->id;
                    @endphp
                    <a
                        href="{{ route('cursos.nomina', $cursoItem) }}"
                        class="nav-link-side {{ $isCurrentCurso ? 'active' : '' }}"
                    >
                        <span class="nav-link-left">
                            <span class="nav-icon-dot nav-icon-indigo">{{ $cursoItem->anio_escolaridad ?? substr($cursoItem->nombre, 0, 1) }}</span>
                            <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                {{ $cursoItem->nombre }} "{{ $cursoItem->paralelo }}"
                            </span>
                        </span>
                        <span class="nav-link-code">{{ $cursoItem->gestion }}</span>
                    </a>
                @empty
                    <div style="padding:0.5rem 0.65rem; font-size:0.78rem; color:rgba(255,255,255,0.5);">
                        No hay cursos activos.
                    </div>
                @endforelse

                @if (isset($curso))
                    <div class="sidebar-section-title">Hojas de {{ $curso->codigo }}</div>
                    <a href="{{ route('cursos.nomina', $curso) }}" class="nav-link-side {{ ($activeTab ?? '') === 'nomina' ? 'active' : '' }}">
                        <span class="nav-link-left">
                            <span class="nav-icon-dot nav-icon-slate">1</span>
                            <span>Curso y Nómina</span>
                        </span>
                    </a>
                    <a href="{{ route('cursos.asistencia', $curso) }}" class="nav-link-side {{ ($activeTab ?? '') === 'asistencia' ? 'active' : '' }}">
                        <span class="nav-link-left">
                            <span class="nav-icon-dot nav-icon-slate">2</span>
                            <span>Asistencia Mensual</span>
                        </span>
                    </a>
                    <a href="{{ route('cursos.notas', $curso) }}" class="nav-link-side {{ ($activeTab ?? '') === 'notas' ? 'active' : '' }}">
                        <span class="nav-link-left">
                            <span class="nav-icon-dot nav-icon-slate">3</span>
                            <span>Notas (10/45/40/5)</span>
                        </span>
                    </a>
                    <a href="{{ route('cursos.centralizador', $curso) }}" class="nav-link-side {{ ($activeTab ?? '') === 'centralizador' ? 'active' : '' }}">
                        <span class="nav-link-left">
                            <span class="nav-icon-dot nav-icon-teal">4</span>
                            <span>Centralizador</span>
                        </span>
                    </a>
                    <a href="{{ route('cursos.agentes', $curso) }}" class="nav-link-side {{ ($activeTab ?? '') === 'agentes' ? 'active' : '' }}">
                        <span class="nav-link-left">
                            <span class="nav-icon-dot nav-icon-blue">5</span>
                            <span>Agentes IA (Etapa 2)</span>
                        </span>
                    </a>
                @endif
            </nav>

            @auth
                <div class="sidebar-footer">
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn-sidebar-logout">
                            <span>↪</span>
                            <span>Cerrar Sesión</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        <!-- Área principal en gris claro suave -->
        <main class="main-content">
            @hasSection('page_heading')
                <div class="sisep-top-row no-print">
                    <div class="sisep-page-heading">
                        @yield('page_heading')
                    </div>
                    @hasSection('breadcrumbs')
                        <nav class="breadcrumb-bar" aria-label="Ruta de ubicación">
                            <span>USTED ESTÁ AQUÍ:</span>
                            @yield('breadcrumbs')
                        </nav>
                    @endif
                </div>
            @else
                @hasSection('breadcrumbs')
                    <div class="sisep-top-row no-print" style="justify-content:flex-end;">
                        <nav class="breadcrumb-bar" aria-label="Ruta de ubicación">
                            <span>USTED ESTÁ AQUÍ:</span>
                            @yield('breadcrumbs')
                        </nav>
                    </div>
                @endif
            @endif

            @if (session('status'))
                <div class="sisep-flash-success no-print">
                    <span>✔ {{ session('status') }}</span>
                    <button type="button" class="sisep-flash-close" data-dismiss-alert aria-label="Cerrar aviso">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert-flash error no-print">
                    <strong>Revisa los datos ingresados:</strong>
                    <ul style="margin:0.35rem 0 0 1.2rem; padding:0;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@auth
<!-- Modal Global de Datos Generales (Docente e Institución) -->
<div class="modal-backdrop" id="modalDatosGenerales" role="dialog" aria-modal="true" aria-labelledby="tituloModalDatos">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="tituloModalDatos">⚙ Datos Generales del Docente e Institución</h3>
            <button type="button" class="modal-close-btn" data-close-modal aria-label="Cerrar">&times;</button>
        </div>
        <form method="POST" action="{{ route('configuracion.update') }}">
            @csrf
            <div class="modal-body">
                <p style="margin-top:0; font-size:0.84rem; color:var(--text-muted);">
                    Estos datos se aplican de manera general en el Tablero, encabezados de planillas, Centralizador y reportes.
                </p>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="cfg_nombre_docente">Nombre del Docente *</label>
                        <input id="cfg_nombre_docente" name="nombre_docente" type="text" class="form-control" value="{{ old('nombre_docente', $configInstitucional->nombre_docente) }}" required>
                    </div>
                    <div class="form-group">
                        <label for="cfg_especialidad">Especialidad</label>
                        <input id="cfg_especialidad" name="especialidad" type="text" class="form-control" placeholder="ej. Matemática y Física" value="{{ old('especialidad', $configInstitucional->especialidad) }}">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="cfg_unidad_educativa">Unidad Educativa *</label>
                        <input id="cfg_unidad_educativa" name="unidad_educativa" type="text" class="form-control" value="{{ old('unidad_educativa', $configInstitucional->unidad_educativa) }}" required>
                    </div>
                    <div class="form-group">
                        <label for="cfg_distrito">Distrito Educativo</label>
                        <input id="cfg_distrito" name="distrito_educativo" type="text" class="form-control" placeholder="ej. Distrito Educativo Pailón" value="{{ old('distrito_educativo', $configInstitucional->distrito_educativo) }}">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="cfg_director">Director(a)</label>
                        <input id="cfg_director" name="director" type="text" class="form-control" placeholder="ej. Lic. Carlos Mendoza" value="{{ old('director', $configInstitucional->director) }}">
                    </div>
                    <div class="form-group">
                        <label for="cfg_gestion">Gestión</label>
                        <input id="cfg_gestion" name="gestion_actual" type="number" class="form-control" min="2020" max="2099" value="{{ old('gestion_actual', $configInstitucional->gestion_actual ?? date('Y')) }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal>Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Datos Generales</button>
            </div>
        </form>
    </div>
</div>

@include('cursos.partials.modal-agente-planificador')
@endauth

<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
