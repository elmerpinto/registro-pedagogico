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
        th, td { border: 1px solid #64748B; padding: 2.5px 2px; text-align: center; }
        thead th { background: #0B2C52; color: #FFFFFF; font-size: 7.5px; }
        td.left, th.left { text-align: left; padding-left: 4px; }
        .wk { background: #F1F5F9; color: #64748B; }
        .p { color: #15803D; font-weight: bold; }
        .f { color: #B91C1C; font-weight: bold; }
        .a { color: #B45309; font-weight: bold; }
        .l { color: #1D4ED8; font-weight: bold; }
    </style>
</head>
<body>
    <div class="hdr">
        <div class="hdr-title">{{ $config->unidad_educativa }} — Planilla Mensual de Asistencia ({{ $matriz['mes_nombre'] }} {{ $anio }})</div>
        <div class="hdr-sub">
            <strong>Distrito Educativo:</strong> {{ $config->distrito_educativo ?: '—' }} |
            <strong>Director(a):</strong> {{ $config->director ?: '—' }} |
            <strong>Docente:</strong> {{ $config->nombre_docente }} ({{ $config->especialidad ?: 'General' }}) |
            <strong>Curso:</strong> {{ $curso->nombre_completo }} ({{ $curso->gestion }})
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:20px;">N°</th>
                <th class="left" style="width:140px;">APELLIDOS Y NOMBRES</th>
                @foreach ($matriz['dias'] as $d)
                    <th class="{{ $d['es_fin_semana'] ? 'wk' : '' }}" style="width:14px;">{{ $d['dia'] }}</th>
                @endforeach
                <th style="background:#157347; width:18px;">P</th>
                <th style="background:#B91C1C; width:18px;">F</th>
                <th style="background:#B45309; width:18px;">A</th>
                <th style="background:#1D4ED8; width:18px;">L</th>
                <th style="background:#0E4B8F; width:30px;">%</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($matriz['estudiantes'] as $idx => $fila)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="left"><strong>{{ strtoupper($fila['nombre_completo']) }}</strong></td>
                    @foreach ($matriz['dias'] as $d)
                        @php
                            $reg = $fila['dias'][$d['fecha']] ?? null;
                            $cod = $reg['codigo'] ?? '';
                            $cls = match ($cod) { 'P' => 'p', 'F' => 'f', 'A' => 'a', 'L' => 'l', default => '' };
                        @endphp
                        <td class="{{ $d['es_fin_semana'] ? 'wk' : '' }} {{ $cls }}">{{ $cod }}</td>
                    @endforeach
                    <td><strong>{{ $fila['resumen']['presentes'] }}</strong></td>
                    <td class="f">{{ $fila['resumen']['faltas'] }}</td>
                    <td class="a">{{ $fila['resumen']['atrasos'] }}</td>
                    <td class="l">{{ $fila['resumen']['licencias'] }}</td>
                    <td><strong>{{ number_format($fila['resumen']['porcentaje_asistencia'], 0) }}%</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top:8px; font-size:7.5px; color:#475569;">
        Códigos: P = Presente | F = Falta | A = Atraso | L = Licencia &bull; Asistencia media del curso: <strong>{{ number_format($matriz['resumen_curso']['promedio_asistencia'], 2) }}%</strong>
    </div>
</body>
</html>
