<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — Registro Pedagógico y Centralizador Académico</title>
    <link rel="stylesheet" href="{{ asset('css/institucional.css') }}">
</head>
<body>
<div class="login-wrapper">
    <!-- Panel izquierdo azul marino con fondo biblioteca sutil y escudo centrado -->
    <section class="login-brand-panel">
        <div class="login-brand-center">
            <img
                src="{{ asset('images/escudo-institucional.svg') }}"
                alt="Escudo Institucional"
                class="login-crest-img"
            >
            <h1 class="login-brand-title">Registro Pedagógico y Centralizador Académico</h1>
            <p class="login-brand-gold">Sistema de Gestión Académica</p>
            <p class="login-brand-sub">
                Plataforma Institucional &bull; Gestión {{ date('Y') }}
            </p>
        </div>
    </section>

    <!-- Panel derecho blanco limpio estilo SISEP -->
    <main class="login-form-panel">
        <div class="login-card">
            <div class="login-card-header">
                <h2>Iniciar Sesión</h2>
                <p>(Inicia sesión con tu correo y contraseña institucional)</p>
            </div>

            @if ($errors->any())
                <div class="alert-flash error" style="margin-bottom:1rem;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf

                <div class="input-group-sisep">
                    <span class="input-addon-left" aria-hidden="true">@</span>
                    <input
                        id="login"
                        type="text"
                        name="login"
                        value="{{ old('login') }}"
                        placeholder="Correo electrónico o usuario"
                        aria-label="Correo electrónico o usuario"
                        required
                        autofocus
                    >
                </div>

                <div class="input-group-sisep">
                    <span class="input-addon-left" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Contraseña"
                        aria-label="Contraseña"
                        required
                    >
                    <button
                        type="button"
                        class="input-addon-right-btn"
                        data-toggle-password="password"
                        title="Mostrar contraseña"
                        aria-label="Mostrar u ocultar contraseña"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>

                <button type="submit" class="btn-login-portal">
                    Ingresar al Portal
                </button>
            </form>

            <div class="login-aux-links">
                <button type="button" id="loginHelpToggle" class="login-help-toggle">
                    ¿Has olvidado tu contraseña? / Ver accesos de prueba
                </button>

                <div id="loginDemoDrawer" class="login-demo-drawer">
                    <strong>Cuentas de prueba habilitadas:</strong>
                    <div style="margin-top:0.25rem;">Docente: <code>docente@colegio.edu</code> / <code>password</code></div>
                    <div>Dirección: <code>director@colegio.edu</code> / <code>password</code></div>
                    <div>
                        <button type="button" class="demo-fill-btn" data-demo-fill data-demo-user="docente@colegio.edu" data-demo-pass="password">
                            Cargar Docente
                        </button>
                        <button type="button" class="demo-fill-btn" data-demo-fill data-demo-user="director@colegio.edu" data-demo-pass="password">
                            Cargar Dirección
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <footer class="login-copyright">
            Registro Pedagógico y Centralizador Académico &copy; {{ date('Y') }} Todos los Derechos Reservados.
        </footer>
    </main>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
