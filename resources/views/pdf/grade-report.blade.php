<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de calificaciones</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1b2e26; }
        h1 { font-size: 18px; margin: 3px 0 6px; }
        p { margin: 3px 0; }
        .school { font-weight: bold; }
        .letterhead { padding-bottom: 10px; border-bottom: 2px solid #214775; margin-bottom: 10px; }
        .logo { float: right; max-width: 104px; max-height: 55px; }
        .legend { color: #3e5149; margin: 10px 0; }
        .warnings { color: #714009; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #dbe4df; padding: 6px; text-align: center; }
        thead th { background: #214775; color: #fff; font-size: 9px; }
        tbody tr:nth-child(even) { background: #f3f6fb; }
        .student { width: 24%; text-align: left; }
        .final { width: 16%; }
        .detail { font-size: 8px; color: #3e5149; }
        .pending { font-size: 8px; color: #714009; }
    </style>
</head>
<body>
    <div class="letterhead">
        @if (is_file($school['logo_absolute_path']))
            <img class="logo" src="{{ $school['logo_absolute_path'] }}" alt="">
        @endif
        <p class="school">{{ $school['name'] }}</p>
        <h1>Reporte de calificaciones</h1>
        <p><strong>{{ $report['subject'] }} · {{ $report['course'] }}</strong></p>
        <p>{{ $report['semester'] }} · Año lectivo {{ $report['year'] }} · Docente {{ $teacher }}</p>
    </div>

    @if ($report['warnings'])
        <ul class="warnings">
            @foreach ($report['warnings'] as $warning)
                <li>{{ $warning }}</li>
            @endforeach
        </ul>
    @endif

    <p class="legend">La nota final sobre 100 es la suma de los porcentajes obtenidos en cada rubro.</p>

    <table>
        <thead>
            <tr>
                <th scope="col" class="student">Estudiante</th>
                @foreach ($report['rubrics'] as $rubric)
                    <th scope="col">{{ $rubric->name }}<br>Máx. {{ (float) $rubric->percentage }} %</th>
                @endforeach
                <th scope="col" class="final">Nota final</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['rows'] as $row)
                <tr>
                    <th scope="row" class="student">{{ $row['name'] }}</th>
                    @foreach ($row['components'] as $component)
                        <td>
                            @if ($component['contribution'] !== null)
                                {{ number_format($component['contribution'], 2, ',', '.') }} %
                                @if (!$component['complete'])
                                    <br><span class="pending">Parcial</span>
                                @endif
                            @else
                                <span class="detail">Sin nota</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="final">
                        @if ($row['final'] === null)
                            <span class="pending">{{ $row['status'] }}</span>
                        @else
                            <strong>{{ number_format($row['final'], 2, ',', '.') }}</strong>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
