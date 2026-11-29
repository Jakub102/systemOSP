<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zestawienie do wypłaty ekwiwalentu OSP — {{ $report['period']['label'] }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1f2937;
            line-height: 1.4;
            margin: 0;
            padding: 18px 22px;
        }
        .header {
            border-bottom: 2px solid #b91c1c;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-title {
            font-size: 15px;
            font-weight: bold;
            color: #111827;
            margin: 0 0 4px 0;
        }
        .header-sub {
            font-size: 9.5px;
            color: #4b5563;
            margin: 0;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            background-color: #f3f4f6;
            border-left: 4px solid #b91c1c;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
            text-transform: uppercase;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #f9fafb;
            font-weight: bold;
            color: #374151;
        }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .total-row td {
            font-weight: bold;
            background-color: #f3f4f6;
        }
        .note {
            font-size: 9px;
            color: #4b5563;
            margin: 6px 0 12px 0;
        }
        .signatures {
            margin-top: 28px;
            width: 100%;
            border: none;
        }
        .signatures td {
            border: none;
            width: 33.3%;
            text-align: center;
            padding-top: 24px;
        }
        .sig-line {
            border-top: 1px solid #6b7280;
            width: 82%;
            margin: 0 auto 4px auto;
        }
        .muted { color: #6b7280; font-size: 8.5px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="header-title">ZESTAWIENIE DO WYPŁATY EKWIWALENTU PIENIĘŻNEGO OSP</p>
        <p class="header-sub">
            {{ $report['firehouse']['name'] ?? 'Ochotnicza Straż Pożarna' }}
            @if(!empty($report['firehouse']['full_address']))
                | {{ $report['firehouse']['full_address'] }}
            @endif
            | Okres: <strong>{{ $report['period']['label'] }}</strong>
            | Wygenerowano: {{ $report['generated_at_formatted'] }}
        </p>
    </div>

    <div class="section-title">1. Zestawienie zbiorcze strażaków ratowników</div>
    @if(count($report['firefighters']) > 0)
        <table>
            <thead>
                <tr>
                    <th class="center" style="width: 5%;">Lp.</th>
                    <th style="width: 22%;">Imię i nazwisko</th>
                    <th style="width: 28%;">Adres zamieszkania</th>
                    <th class="center" style="width: 9%;">Akcje</th>
                    <th class="num" style="width: 14%;">Czas łączny</th>
                    <th class="num" style="width: 10%;">Godz. rozp.</th>
                    @if($report['summary']['hourly_rate'] !== null)
                        <th class="num" style="width: 12%;">Kwota (zł)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($report['firefighters'] as $index => $ff)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td><strong>{{ $ff['full_name'] }}</strong></td>
                        <td>{{ $ff['address'] ?? '—' }}</td>
                        <td class="center">{{ $ff['incidents_count'] }}</td>
                        <td class="num">{{ $ff['total_duration_formatted'] }}</td>
                        <td class="num"><strong>{{ $ff['billable_hours'] }}</strong></td>
                        @if($report['summary']['hourly_rate'] !== null)
                            <td class="num">{{ number_format((float) $ff['equivalent_amount'], 2, ',', ' ') }}</td>
                        @endif
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3">RAZEM ({{ $report['summary']['firefighters_count'] }} strażaków, {{ $report['summary']['incidents_count'] }} zdarzeń)</td>
                    <td class="center">—</td>
                    <td class="num">{{ $report['summary']['total_duration_formatted'] }}</td>
                    <td class="num">{{ $report['summary']['total_billable_hours'] }}</td>
                    @if($report['summary']['hourly_rate'] !== null)
                        <td class="num">{{ number_format((float) $report['summary']['total_equivalent_amount'], 2, ',', ' ') }} zł</td>
                    @endif
                </tr>
            </tbody>
        </table>

        <p class="note">
            Podstawa naliczenia: art. 15 ustawy o Ochotniczych Strażach Pożarnych — za każdą rozpoczętą godzinę udziału w działaniu ratowniczym od zgłoszenia do powrotu.
            @if($report['summary']['hourly_rate'] !== null)
                Zastosowana stawka: <strong>{{ number_format((float) $report['summary']['hourly_rate'], 2, ',', ' ') }} zł / godz.</strong>
            @endif
        </p>

        <div class="section-title">2. Wykaz szczegółowy udziału w zdarzeniach</div>
        @foreach($report['firefighters'] as $ff)
            <p style="margin: 8px 0 4px 0; font-weight: bold;">
                {{ $ff['full_name'] }} — {{ $ff['incidents_count'] }} zdarzeń, {{ $ff['total_duration_formatted'] }} ({{ $ff['billable_hours'] }} godz. rozpoczętych)
            </p>
            <table>
                <thead>
                    <tr>
                        <th style="width: 14%;">Nr zdarzenia</th>
                        <th style="width: 24%;">Rodzaj i miejsce</th>
                        <th style="width: 18%;">Alarm</th>
                        <th style="width: 18%;">Powrót</th>
                        <th class="num" style="width: 14%;">Czas trwania</th>
                        <th class="num" style="width: 12%;">Godz. rozp.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ff['incidents'] as $inc)
                        <tr>
                            <td>{{ $inc['external_id'] ?? '#'.$inc['id'] }}</td>
                            <td>{{ $inc['sub_category'] }}<br><span class="muted">{{ $inc['address'] }}</span></td>
                            <td>{{ $inc['incident_time_formatted'] }}</td>
                            <td>{{ $inc['ended_at_formatted'] }}</td>
                            <td class="num">{{ $inc['duration_formatted'] }}</td>
                            <td class="num">{{ $inc['billable_hours'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    @else
        <p>Brak zakończonych zdarzeń z udziałem strażaków w wybranym okresie.</p>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line"></div>
                <div class="muted">Skarbnik OSP</div>
            </td>
            <td>
                <div class="sig-line"></div>
                <div class="muted">Naczelnik OSP</div>
            </td>
            <td>
                <div class="sig-line"></div>
                <div class="muted">Prezes OSP</div>
            </td>
        </tr>
    </table>
</body>
</html>
