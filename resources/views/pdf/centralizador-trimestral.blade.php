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
        th, td { border: 1px solid #334155; padding: 3px 3px; text-align: center; }
        td.left, th.left { text-align: left; padding-left: 4px; }
        .bg-gold { background: #F7CA44; font-weight: bold; }
        .bg-blue { background: #B4C6E7; font-weight: bold; }
        .bg-green { background: #C6E0B4; font-weight: bold; }
        .bg-yellow { background: #FEF08A; font-weight: bold; }
        .bg-gray { background: #E2E8F0; font-weight: bold; font-size: 7px; }
    </style>
</head>
<body>
    @php
        $fmt = fn ($val) => $val !== null ? rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.') : '';
    @endphp

    <div class="hdr">
        <div class="hdr-title">
            {{ $config->unidad_educativa }} — Centralizador Anual por Trimestres
            {{ $materia ? "({$materia->nombre})" : '(Consolidado Materias)' }}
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
                <th rowspan="2" style="width:22px;">N°</th>
                <th rowspan="2" class="left" style="width:165px;">APELLIDOS Y NOMBRES</th>
                @foreach ($centralizadorTrimestral['periodos'] as $idx => $per)
                    @php
                        $hdrBg = match ($idx % 3) { 0 => 'bg-green', 1 => 'bg-blue', default => 'bg-yellow' };
                    @endphp
                    <th colspan="4" class="{{ $hdrBg }}">{{ strtoupper($per->nombre) }}</th>
                @endforeach
                <th colspan="2" class="bg-gold">ANUAL</th>
                <th rowspan="2" class="bg-gold" style="width:62px;">ESTADO</th>
            </tr>
            <tr>
                @foreach ($centralizadorTrimestral['periodos'] as $idx => $per)
                    @php
                        $subBg = match ($idx % 3) { 0 => 'bg-green', 1 => 'bg-blue', default => 'bg-yellow' };
                    @endphp
                    <th class="bg-gray">EVAL. MAESTRO</th>
                    <th class="bg-gray">AUTOEVAL.</th>
                    <th class="{{ $subBg }}">PROM. TRIM.</th>
                    <th class="{{ $subBg }}">VAL. CUAL.</th>
                @endforeach
                <th class="bg-green">PROM. TOTAL</th>
                <th class="bg-blue">VAL. CUAL.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($centralizadorTrimestral['estudiantes'] as $idx => $fila)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="left"><strong>{{ strtoupper($fila['nombre_completo']) }}</strong></td>
                    @foreach ($centralizadorTrimestral['periodos'] as $pIdx => $per)
                        @php
                            $dp = $fila['periodos'][$per->id] ?? null;
                            $subBg = match ($pIdx % 3) { 0 => 'bg-green', 1 => 'bg-blue', default => 'bg-yellow' };
                        @endphp
                        <td>{{ $fmt($dp['evaluacion_maestro'] ?? null) }}</td>
                        <td style="color:#B91C1C; font-weight:bold;">{{ $fmt($dp['autoevaluacion'] ?? null) }}</td>
                        <td class="{{ $subBg }}">{{ $fmt($dp['promedio_trimestral'] ?? null) }}</td>
                        <td class="{{ $subBg }}">{{ $dp['valoracion_cualitativa'] ?? '' }}</td>
                    @endforeach
                    <td class="bg-green">{{ $fmt($fila['anual']['promedio_total']) }}</td>
                    <td class="bg-blue">{{ $fila['anual']['valoracion_cualitativa'] ?? '' }}</td>
                    <td><strong>{{ $fila['estado'] }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top:8px; font-size:7.5px; color:#475569;">
        Valoración Cualitativa: ED (0-50 En Desarrollo) | DA (51-68 Desarrollo Aceptable) | DO (69-84 Desarrollo Óptimo) | DP (85-100 Desarrollo Pleno)
    </div>
</body>
</html>
