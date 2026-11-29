<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Ekwiwalent — {{ $report['incident']['external_id'] ?? '#'.$report['incident']['id'] }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #1f2937;
            line-height: 1.45;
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
        .header-sub { font-size: 9.5px; color: #4b5563; margin: 0; }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            background-color: #f3f4f6;
            border-left: 4px solid #b91c1c;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
            text-transform: uppercase;
        }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th, .meta-label { background-color: #f9fafb; font-weight: bold; color: #374151; }
        .meta-label { width: 26%; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .total-row td { font-weight: bold; background-color: #f3f4f6; }
        .signatures { margin-top: 28px; width: 100%; border: none; }
        .signatures td { border: none; width: 50%; text-align: center; padding-top: 24px; }
        .sig-line { border-top: 1px solid #6b7280; width: 75%; margin: 0 auto 4px auto; }
        .muted { color: #6b7280; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="header-title">ZESTAWIENIE EKWIWALENTU — ZDARZENIE {{ $report['incident']['external_id'] ?? '#'.$report['incident']['id'] }}</p>
        <p class="header-sub">
            {{ $report['firehouse']['name'] ?? 'Ochotnicza Straż Pożarna' }}
            @if(!empty($report['firehouse']['full_address']))
                | {{ $report['firehouse']['full_address'] }}
            @endif
            | Wygenerowano: {{ $report['generated_at_formatted'] }}
        </p>
    </div>

    <div class="section-title">1. Dane zdarzenia i czas do powrotu</div>
    <table>
        <tr>
            <td class="meta-label">Numer zdarzenia</td>
            <td>{{ $report['incident']['external_id'] ?? '#'.$report['incident']['id'] }} ({{ $report['incident']['status'] }})</td>
            <td class="meta-label">Kategoria</td>
            <td>{{ $report['incident']['category_label'] }} ({{ $report['incident']['main_category'] }})</td>
        </tr>
        <tr>
            <td class="meta-label">Rodzaj i miejsce</td>
            <td colspan="3">{{ $report['incident']['sub_category'] }} — {{ $report['incident']['address'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">Godzina alarmu</td>
            <td>{{ $report['timing']['incident_time_formatted'] ?? '—' }}</td>
            <td class="meta-label">Powrót do remizy</td>
            <td>{{ $report['timing']['ended_at_formatted'] ?? 'Brak (w trakcie)' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Czas trwania</td>
            <td><strong>{{ $report['timing']['duration_formatted'] }}</strong></td>
            <td class="meta-label">Rozpoczęte godziny</td>
            <td><strong>{{ $report['timing']['billable_hours_per_firefighter'] }} godz.</strong></td>
        </tr>
    </table>

    <div class="section-title">2. Strażacy biorący udział ({{ $report['summary']['participants_count'] }})</div>
    @if(count($report['participants']) > 0)
        <table>
            <thead>
                <tr>
                    <th class="center" style="width: 6%;">Lp.</th>
                    <th style="width: 24%;">Imię i nazwisko</th>
                    <th style="width: 28%;">Adres zamieszkania</th>
                    <th class="num" style="width: 15%;">Czas udziału</th>
                    <th class="num" style="width: 12%;">Godz. rozp.</th>
                    @if($report['summary']['hourly_rate'] !== null)
                        <th class="num" style="width: 15%;">Kwota (zł)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($report['participants'] as $index => $p)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td><strong>{{ $p['full_name'] }}</strong></td>
                        <td>{{ $p['address'] ?? '—' }}</td>
                        <td class="num">{{ $p['duration_formatted'] }}</td>
                        <td class="num"><strong>{{ $p['billable_hours'] }}</strong></td>
                        @if($report['summary']['hourly_rate'] !== null)
                            <td class="num">{{ number_format((float) $p['equivalent_amount'], 2, ',', ' ') }}</td>
                        @endif
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="4">RAZEM</td>
                    <td class="num">{{ $report['summary']['total_billable_hours'] }}</td>
                    @if($report['summary']['hourly_rate'] !== null)
                        <td class="num">{{ number_format((float) $report['summary']['total_equivalent_amount'], 2, ',', ' ') }} zł</td>
                    @endif
                </tr>
            </tbody>
        </table>
    @else
        <p>Brak zarejestrowanych uczestników dla tego zdarzenia.</p>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line"></div>
                <div class="muted">Naczelnik / Dowódca OSP</div>
            </td>
            <td>
                <div class="sig-line"></div>
                <div class="muted">Prezes / Skarbnik OSP</div>
            </td>
        </tr>
    </table>
</body>
</html>
