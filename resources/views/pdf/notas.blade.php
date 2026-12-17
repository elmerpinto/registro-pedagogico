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
        .bg-gray { background: #E2E8F0; font-weight: bold; }
        .bg-head { background: #F8FAFC; font-weight: bold; font-size: 7px; }
    </style>
</head>
<body>
    @php
        $fmt = fn ($val) => $val !== null ? rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.') : '';
        $evals = collect($planilla['evaluaciones']);
        $evalSer = $evals->where('criterio', 'ser')->values();
        $evalSaber = $evals->where('criterio', 'saber')->values();
        $evalHacer = $evals->where('criterio', 'hacer')->values();
        $evalAuto = $evals->where('criterio', 'autoevaluacion')->values();

        $colSer = $evalSer->count() + 1;
        $colSaber = $evalSaber->count() + 1;
        $colHacer = $evalHacer->count() + 1;
        $colMaestroTotal = $colSer + $colSaber + $colHacer + 1;
        $colAuto = $evalAuto->count() + 1;
    @endphp

    <div class="hdr">
        <div class="hdr-title">{{ $config->unidad_educativa }} — Registro de Calificaciones ({{ $periodo->nombre }})</div>
        <div class="hdr-sub">
            <strong>Distrito:</strong> {{ $config->distrito_educativo ?: '—' }} |
            <strong>Director(a):</strong> {{ $config->director ?: '—' }} |
            <strong>Docente:</strong> {{ $config->nombre_docente }} |
            <strong>Materia:</strong> {{ $materia->nombre }} |
            <strong>Curso:</strong> {{ $curso->nombre_completo }} ({{ $curso->gestion }})
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="3" style="width:22px;">N°</th>
                <th rowspan="3" class="left" style="width:160px;">APELLIDOS Y NOMBRES</th>
                <th colspan="{{ $colMaestroTotal }}" class="bg-gold">EVALUACIÓN DEL MAESTRO (95 PUNTOS)</th>
                <th colspan="{{ $colAuto }}" class="bg-green">AUTOEVALUACIÓN (5)</th>
                <th rowspan="3" class="bg-blue" style="width:42px;">PROM. TOTAL</th>
                <th rowspan="3" class="bg-gold" style="width:62px;">ESTADO</th>
            </tr>
            <tr>
                <th colspan="{{ $colSer }}" class="bg-blue">SER (10)</th>
                <th colspan="{{ $colSaber }}" class="bg-blue">SABER (45)</th>
                <th colspan="{{ $colHacer }}" class="bg-blue">HACER (40)</th>
                <th rowspan="2" class="bg-gold" style="width:36px;">TOTAL</th>
                @foreach ($evalAuto as $ev)
                    <th rowspan="2" class="bg-head">{{ strtoupper($ev['titulo']) }}</th>
                @endforeach
                <th rowspan="2" class="bg-green" style="width:36px;">PROM.</th>
            </tr>
            <tr>
                @foreach ($evalSer as $ev)
                    <th class="bg-head">{{ strtoupper($ev['titulo']) }}</th>
                @endforeach
                <th class="bg-blue">PROM.</th>

                @foreach ($evalSaber as $ev)
                    <th class="bg-head">{{ strtoupper($ev['titulo']) }}</th>
                @endforeach
                <th class="bg-blue">PROM.</th>

                @foreach ($evalHacer as $ev)
                    <th class="bg-head">{{ strtoupper($ev['titulo']) }}</th>
                @endforeach
                <th class="bg-blue">PROM.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($planilla['estudiantes'] as $idx => $est)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="left"><strong>{{ strtoupper($est['nombre_completo']) }}</strong></td>
                    @foreach ($evalSer as $ev)
                        <td>{{ $fmt($est['notas'][$ev['id']]['nota'] ?? null) }}</td>
                    @endforeach
                    <td class="bg-gray">{{ $fmt($est['dimensiones']['ser']) }}</td>

                    @foreach ($evalSaber as $ev)
                        <td>{{ $fmt($est['notas'][$ev['id']]['nota'] ?? null) }}</td>
                    @endforeach
                    <td class="bg-gray">{{ $fmt($est['dimensiones']['saber']) }}</td>

                    @foreach ($evalHacer as $ev)
                        <td>{{ $fmt($est['notas'][$ev['id']]['nota'] ?? null) }}</td>
                    @endforeach
                    <td class="bg-gray">{{ $fmt($est['dimensiones']['hacer']) }}</td>

                    <td class="bg-gold">{{ $fmt($est['evaluacion_maestro']) }}</td>

                    @foreach ($evalAuto as $ev)
                        <td>{{ $fmt($est['notas'][$ev['id']]['nota'] ?? null) }}</td>
                    @endforeach
                    <td class="bg-green">{{ $fmt($est['dimensiones']['autoevaluacion']) }}</td>

                    <td class="bg-blue">{{ $fmt($est['promedio']) }}</td>
                    <td>
                        <strong>
                            @if ($est['aprobado'] === null)
                                SIN NOTAS
                            @elseif ($est['aprobado'])
                                APROBADO
                            @else
                                REPROBADO
                            @endif
                        </strong>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
