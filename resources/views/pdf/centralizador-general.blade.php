<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #0F172A; }
        .hdr { border: 1px solid #0B2C52; padding: 6px 10px; margin-bottom: 8px; }
        .hdr-title { font-size: 12px; font-weight: bold; color: #0B2C52; text-transform: uppercase; }
        .hdr-sub { font-size: 8.5px; color: #334155; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #475569; padding: 3px 4px; text-align: center; }
        thead th { background: #0B2C52; color: #FFFFFF; font-size: 7.8px; }
        td.left, th.left { text-align: left; padding-left: 5px; }
    </style>
</head>
<body>
    @php
        $fmt = fn ($val) => $val !== null ? rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.') : '—';
    @endphp

    <div class="hdr">
        <div class="hdr-title">
            {{ $config->unidad_educativa }} — Centralizador General
            {{ $periodo ? "({$periodo->nombre})" : '(Consolidado Anual)' }}
        </div>
        <div class="hdr-sub">
            <strong>Distrito:</strong> {{ $config->distrito_educativo ?: '—' }} |
            <strong>Director(a):</strong> {{ $config->director ?: '—' }} |
            <strong>Docente:</strong> {{ $config->nombre_docente }} |
            <strong>Curso:</strong> {{ $curso->nombre_completo }} ({{ $curso->gestion }})
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:22px;">N°</th>
                <th class="left" style="width:170px;">APELLIDOS Y NOMBRES</th>
                @foreach ($centralizador['materias'] as $mat)
                    <th>{{ $mat['codigo'] }}<br><span style="font-size:6.5px; font-weight:normal;">{{ $mat['nombre'] }}</span></th>
                @endforeach
                <th style="background:#0E4B8F;">PROM. GRAL.</th>
                <th style="background:#157347;">% ASIST.</th>
                <th>FALTAS</th>
                <th>PUESTO</th>
                <th>SITUACIÓN</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($centralizador['estudiantes'] as $idx => $fila)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="left"><strong>{{ strtoupper($fila['nombre_completo']) }}</strong></td>
                    @foreach ($centralizador['materias'] as $mat)
                        @php $promMat = $fila['promedios_por_materia'][$mat['id']]['promedio'] ?? null; @endphp
                        <td>{{ $fmt($promMat) }}</td>
                    @endforeach
                    <td><strong>{{ $fila['promedio_general'] !== null ? number_format($fila['promedio_general'], 2) : '—' }}</strong></td>
                    <td>{{ number_format($fila['asistencia']['porcentaje_asistencia'], 1) }}%</td>
                    <td>{{ $fila['asistencia']['faltas'] }}</td>
                    <td>{{ $fila['puesto'] !== null ? '#' . $fila['puesto'] : '—' }}</td>
                    <td><strong>{{ strtoupper($fila['situacion']) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
