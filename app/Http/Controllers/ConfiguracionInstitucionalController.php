<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionInstitucional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfiguracionInstitucionalController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre_docente' => ['required', 'string', 'max:150'],
            'especialidad' => ['nullable', 'string', 'max:150'],
            'unidad_educativa' => ['required', 'string', 'max:150'],
            'distrito_educativo' => ['nullable', 'string', 'max:150'],
            'director' => ['nullable', 'string', 'max:150'],
            'gestion_actual' => ['nullable', 'integer', 'min:2020', 'max:2099'],
        ]);

        $config = ConfiguracionInstitucional::actual();
        $config->update([
            ...$data,
            'gestion_actual' => $data['gestion_actual'] ?? (int) date('Y'),
        ]);

        return back()->with('status', 'Datos generales del docente y Unidad Educativa actualizados en todo el sistema.');
    }
}
