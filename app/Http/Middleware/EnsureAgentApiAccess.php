<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege los endpoints internos de consolidado y agentes de IA.
 * Permite acceso si:
 * 1) Existe sesión web autenticada, o
 * 2) El encabezado X-Agent-Key coincide con AGENT_API_KEY (cuando está configurado), o
 * 3) En entorno local sin AGENT_API_KEY configurado para facilitar pruebas rápidas con curl/Postman.
 */
class EnsureAgentApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()) {
            return $next($request);
        }

        $configuredKey = config('services.agentes.api_key');
        if (! empty($configuredKey)) {
            $providedKey = $request->header('X-Agent-Key');
            if (is_string($providedKey) && hash_equals($configuredKey, $providedKey)) {
                return $next($request);
            }

            return response()->json([
                'ok' => false,
                'error' => 'No autorizado. Inicia sesión o envía un X-Agent-Key válido.',
            ], 401);
        }

        if (app()->environment('local', 'testing')) {
            return $next($request);
        }

        return response()->json([
            'ok' => false,
            'error' => 'Acceso restringido.',
        ], 401);
    }
}
