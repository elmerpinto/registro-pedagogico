<?php

use App\Http\Controllers\AgentePlanificadorController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ConfiguracionInstitucionalController;
use App\Http\Controllers\CursoAsistenciaController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\CursoGestionController;
use App\Http\Controllers\CursoHojaController;
use App\Http\Controllers\CursoNotasController;
use App\Http\Controllers\CursoReportePdfController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/configuracion-institucional', [ConfiguracionInstitucionalController::class, 'update'])
        ->name('configuracion.update');

    // Agente Planificador (PDC + Exportación Word .docx Carta Vertical)
    Route::prefix('agentes/planificador')->group(function () {
        Route::get('/', [AgentePlanificadorController::class, 'index'])->name('agentes.planificador.index');
        Route::post('/generar', [AgentePlanificadorController::class, 'generar'])->name('agentes.planificador.generar');
        Route::get('/{planificacion}/docx', [AgentePlanificadorController::class, 'descargarDocx'])->name('agentes.planificador.docx');
        Route::delete('/{planificacion}', [AgentePlanificadorController::class, 'destroy'])->name('agentes.planificador.destroy');
    });

    Route::get('/cursos', [CursoController::class, 'index'])->name('cursos.index');
    Route::post('/cursos', [CursoController::class, 'store'])->name('cursos.store');
    Route::get('/cursos/{curso}', [CursoController::class, 'show'])->name('cursos.show');
    Route::delete('/cursos/{curso}', [CursoController::class, 'destroy'])->name('cursos.destroy');

    // Estructura modular por Hojas / Pestañas independientes del curso
    Route::prefix('cursos/{curso}')->group(function () {
        // Hoja 1: Curso y Nómina
        Route::get('/nomina', [CursoHojaController::class, 'nomina'])->name('cursos.nomina');
        Route::post('/estudiantes', [CursoGestionController::class, 'storeEstudiante'])->name('cursos.estudiantes.store');
        Route::put('/estudiantes/{estudiante}', [CursoGestionController::class, 'updateEstudiante'])->name('cursos.estudiantes.update');
        Route::delete('/estudiantes/{estudiante}', [CursoGestionController::class, 'destroyEstudiante'])->name('cursos.estudiantes.destroy');
        Route::post('/materias', [CursoGestionController::class, 'storeMateria'])->name('cursos.materias.store');
        Route::post('/periodos', [CursoGestionController::class, 'storePeriodo'])->name('cursos.periodos.store');

        // Hoja 2: Asistencia Mensual + PDF Tamaño Carta
        Route::get('/asistencia', [CursoHojaController::class, 'asistencia'])->name('cursos.asistencia');
        Route::post('/asistencia', [CursoAsistenciaController::class, 'guardarLote'])->name('cursos.asistencia.guardar');
        Route::get('/asistencia/pdf', [CursoReportePdfController::class, 'asistenciaPdf'])->name('cursos.asistencia.pdf');

        // Hoja 3: Notas por Materia (por Trimestre) + PDF Tamaño Carta
        Route::get('/notas', [CursoHojaController::class, 'notas'])->name('cursos.notas');
        Route::post('/evaluaciones', [CursoNotasController::class, 'storeEvaluacion'])->name('cursos.evaluaciones.store');
        Route::delete('/evaluaciones/{evaluacion}', [CursoNotasController::class, 'destroyEvaluacion'])->name('cursos.evaluaciones.destroy');
        Route::post('/notas', [CursoNotasController::class, 'guardarLote'])->name('cursos.notas.guardar');
        Route::get('/notas/pdf', [CursoReportePdfController::class, 'notasPdf'])->name('cursos.notas.pdf');

        // Hoja 4: Centralizador (Anual por Trimestres + General Multi-Materia) + PDF Tamaño Carta
        Route::get('/centralizador', [CursoHojaController::class, 'centralizador'])->name('cursos.centralizador');
        Route::get('/centralizador/pdf', [CursoReportePdfController::class, 'centralizadorPdf'])->name('cursos.centralizador.pdf');

        // Hoja extensible Etapa 2: Preparación de los 3 Agentes IA
        Route::get('/agentes-ia', [CursoHojaController::class, 'agentesIa'])->name('cursos.agentes');
    });
});
