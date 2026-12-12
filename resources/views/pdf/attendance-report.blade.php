<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Asistencia</title>
    <style>
        @page { margin: 28px 32px; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1e293b;
        }

        .letterhead {
            width: 100%;
            border-bottom: 2px solid #214775;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .letterhead td { vertical-align: middle; }
        .letterhead .logo { width: 112px; }
        .letterhead .logo img { max-width: 104px; max-height: 56px; }
        .letterhead .school-name { font-size: 13px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .letterhead .school-meta { font-size: 8.5px; color: #64748b; line-height: 1.5; margin-top: 2px; }

        .report-title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            color: #214775;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin: 6px 0 12px;
        }

        .info-table { width: 100%; margin-bottom: 12px; border-collapse: collapse; }
        .info-table td { padding: 3px 6px; font-size: 9.5px; }
        .info-table .label { color: #64748b; font-weight: bold; width: 90px; }
        .info-table .value { color: #0f172a; }

        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th {
            background: #0f172a;
            color: #ffffff;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 6px 4px;
            text-align: center;
            border: 1px solid #0f172a;
        }
        table.data th.name-col, table.data td.name-col { text-align: left; }
        table.data td {
            padding: 5px 4px;
            font-size: 9px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }
        table.data tr:nth-child(even) { background: #f8fafc; }
        .warn { color: #b45309; font-weight: bold; }

        .footer {
            margin-top: 18px;
            font-size: 8px;
            color: #94a3b8;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }

        .legend { margin-top: 10px; font-size: 8px; color: #64748b; }
    </style>
</head>
<body>

    <table class="letterhead">
        <tr>
            <td class="logo">
                @if (file_exists($school['logo_absolute_path']))
                    <img src="{{ $school['logo_absolute_path'] }}">
                @endif
            </td>
            <td>
                <div class="school-name">{{ $school['name'] }}</div>
                <div class="school-meta">
                    @if ($school['regional_direction']) {{ $school['regional_direction'] }} @endif
                    @if ($school['province'] || $school['canton'] || $school['district'])
                        — {{ collect([$school['province'], $school['canton'], $school['district']])->filter()->implode(', ') }}
                    @endif
                    <br>
                    @if ($school['address']) {{ $school['address'] }} @endif
                    @if ($school['phone']) &nbsp;·&nbsp; Tel: {{ $school['phone'] }} @endif
                    @if ($school['email']) &nbsp;·&nbsp; {{ $school['email'] }} @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="report-title">Registro de Asistencia por Sección</div>

    <table class="info-table">
        <tr>
            <td class="label">Sección:</td>
            <td class="value">{{ $courseName }}</td>
            <td class="label">Materia:</td>
            <td class="value">{{ $subject->name }}</td>
        </tr>
        <tr>
            <td class="label">Semestre:</td>
            <td class="value">{{ $semesterName }}</td>
            <td class="label">Docente:</td>
            <td class="value">{{ $teacherName }}</td>
        </tr>
        <tr>
            <td class="label">Generado:</td>
            <td class="value" colspan="3">{{ $generatedAt->translatedFormat('d \d\e F \d\e Y, h:i A') }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:24px;">#</th>
                <th class="name-col" style="width:150px;">Estudiante</th>
                <th>Aus. Injust.</th>
                <th>Aus. Just.</th>
                <th>Tard. Injust.</th>
                <th>Tard. Just.</th>
                <th>Escape</th>
                <th>Lecciones</th>
                <th>Presente</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="name-col">{{ $row['name'] }}</td>
                    <td>{{ $row['ausencia_injustificada'] }}</td>
                    <td>{{ $row['ausencia_justificada'] }}</td>
                    <td>
                        {{ $row['tardia_injustificada'] }}
                        @if ($row['ausencias_generadas'] > 0)
                            <span class="warn">(+{{ $row['ausencias_generadas'] }} AI)</span>
                        @endif
                    </td>
                    <td>{{ $row['tardia_justificada'] }}</td>
                    <td>{{ $row['escape'] }}</td>
                    <td>{{ $row['lecciones'] }}</td>
                    <td><strong>{{ $row['presente'] }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="legend">
        AI: Ausencia Injustificada · Aus. Just.: Ausencia Justificada · Tard.: Tardía · "(+N AI)": ausencias injustificadas generadas por cada 3 tardías injustificadas (las justificadas no restan) · Presente: lecciones sin ausencias ni escapes.
    </p>

    <div class="footer">
        Documento generado automáticamente por Scholaris — {{ $school['name'] }}
    </div>

</body>
</html>
