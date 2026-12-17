<?php

use App\Http\Controllers\Api\CursoConsolidadoApiController;
use App\Http\Middleware\EnsureAgentApiAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/cursos/{curso}')
    ->middleware(['web', EnsureAgentApiAccess::class])
    ->group(function () {
        Route::get('/consolidado', [CursoConsolidadoApiController::class, 'consolidado'])
            ->name('api.cursos.consolidado');
        Route::get('/asistencia', [CursoConsolidadoApiController::class, 'asistenciaMensual'])
            ->name('api.cursos.asistencia');
        Route::get('/materias/{materia}/notas', [CursoConsolidadoApiController::class, 'notasMateria'])
            ->name('api.cursos.materias.notas');

        // Endpoints dedicados para la Etapa 2 de Agentes IA
        Route::get('/agentes/analista', [CursoConsolidadoApiController::class, 'agenteAnalista'])
            ->name('api.cursos.agentes.analista');
        Route::get('/agentes/planificador', [CursoConsolidadoApiController::class, 'agentePlanificador'])
            ->name('api.cursos.agentes.planificador');
        Route::get('/agentes/didactico', [CursoConsolidadoApiController::class, 'agenteDidactico'])
            ->name('api.cursos.agentes.didactico');
    });
