<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rapport de Production des Jus - {{ $report->reference }}</title>
    @php
        $L = \App\Models\JuiceProductionLine::class;
        $colors = ['ananas' => '#ca8a04', 'ananas_bissap' => '#be123c', 'ananas_gingembre' => '#b45309', 'ananas_epice' => '#ea580c'];
    @endphp
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 10px; color: #1f2937; margin: 0; padding: 15px; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; border-bottom: 2px solid #4d7c0f; }
        .company-name { font-size: 18px; font-weight: bold; color: #059669; text-transform: uppercase; }
        .company-sub { font-size: 9px; color: #6b7280; }
        .report-title { font-size: 14px; font-weight: bold; text-align: right; color: #111827; }
        .report-ref { font-size: 11px; color: #4d7c0f; font-weight: bold; text-align: right; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #ffffff; background-color: #1f2937; padding: 4px 8px; margin: 12px 0 0 0; }
        .info-box { width: 100%; border-collapse: collapse; margin-bottom: 10px; background-color: #f9fafb; border: 1px solid #e5e7eb; }
        .info-box td { padding: 6px 10px; font-size: 9px; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid th { background-color: #ecfccb; color: #365314; font-size: 8.5px; font-weight: bold; text-transform: uppercase; padding: 5px; border: 1px solid #d9f99d; text-align: left; }
        .grid td { padding: 5px; border: 1px solid #e5e7eb; font-size: 9px; vertical-align: top; }
        .grid tfoot td { background-color: #f7fee7; font-weight: bold; border-top: 2px solid #65a30d; }
        .kpi { width: 100%; border-collapse: collapse; margin: 10px 0; }
        .kpi td { width: 25%; text-align: center; padding: 8px; border: 1px solid #e5e7eb; }
        .kpi .label { font-size: 8px; color: #6b7280; text-transform: uppercase; font-weight: bold; }
        .kpi .value { font-size: 16px; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .rose { color: #e11d48; }
        .green { color: #047857; }
        .amber { color: #b45309; }
        .signatures { width: 100%; margin-top: 35px; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; vertical-align: top; font-size: 10px; font-weight: bold; }
        .sig-line { margin-top: 45px; border-bottom: 1px solid #9ca3af; width: 180px; margin-left: auto; margin-right: auto; }
    </style>
</head>
<body>

    <!-- En-tête -->
    <table class="header-table">
        <tr>
            <td style="width: 75px; vertical-align: top; padding: 0 12px 8px 0;">
                <img src="{{ public_path('images/logo.jpg') }}" style="width: 70px; height: auto;" alt="Logo Bio Farm Trading">
            </td>
            <td style="vertical-align: top;">
                <div class="company-name">BIO FARM TRADING</div>
                <div class="company-sub">Unité de production des jus</div>
                <div class="company-sub">Lomé, Togo</div>
            </td>
            <td style="vertical-align: top;" class="text-right">
                <div class="report-title">RAPPORT JOURNALIER DE PRODUCTION DES JUS</div>
                <div class="report-ref">Réf : {{ $report->reference }}</div>
                <div class="company-sub" style="margin-top: 4px;">Date de production : {{ $report->date_production->format('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <table class="info-box">
        <tr>
            <td><strong>Responsable :</strong> {{ $report->user->name ?? '-' }}</td>
            <td class="text-right"><strong>Saisi le :</strong> {{ $report->created_at->format('d/m/Y à H:i') }}</td>
        </tr>
    </table>

    <!-- Totaux bouteilles -->
    <table class="kpi">
        <tr>
            <td><div class="label">Total bouteilles ({{ $L::BOUTEILLE_ML }} ml)</div><div class="value">{{ $report->total_bouteilles }}</div><div class="label" style="font-weight: normal; text-transform: none;">soit {{ $L::formatQty($report->total_volume_litres, 'L') }}</div></td>
            <td><div class="label">Bouteilles cassées</div><div class="value rose">{{ $report->total_cassees }}</div></td>
            <td><div class="label">Étiquetées</div><div class="value green">{{ $report->total_etiquetees }}</div></td>
            <td><div class="label">Non étiquetées</div><div class="value amber">{{ $report->total_non_etiquetees }}</div></td>
        </tr>
    </table>

    <table class="info-box">
        <tr>
            <td><strong>Bouteilles vides utilisées ce jour</strong> (produites + cassées) : <strong>{{ $report->bouteilles_vides_utilisees }}</strong></td>
            <td class="text-right"><strong>Stock de bouteilles vides restant au {{ $report->date_production->format('d/m/Y') }} :</strong>&nbsp;<strong class="{{ $report->stock_bouteilles_vides < 0 ? 'rose' : 'green' }}">{{ number_format($report->stock_bouteilles_vides, 0, ',', ' ') }}</strong></td>
        </tr>
    </table>

    <!-- Bouteilles par variante -->
    <div class="section-title">Bouteilles de {{ $L::BOUTEILLE_ML }} ml par variante</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Variante</th>
                <th class="text-right">Produites</th>
                <th class="text-right">Volume</th>
                <th class="text-right">Cassées</th>
                <th class="text-right">Étiquetées</th>
                <th class="text-right">Non étiquetées</th>
                <th>Raison du non-étiquetage</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report->lines as $line)
                <tr>
                    <td style="font-weight: bold; color: {{ $colors[$line->variante] ?? '#111827' }};">{{ $line->label }}</td>
                    <td class="text-right" style="font-weight: bold;">{{ $line->bouteilles_produites }}</td>
                    <td class="text-right">{{ $L::formatQty($line->volume_litres, 'L') }}</td>
                    <td class="text-right rose">{{ $line->bouteilles_cassees }}</td>
                    <td class="text-right green">{{ $line->bouteilles_etiquetees }}</td>
                    <td class="text-right amber" style="font-weight: bold;">{{ $line->bouteilles_non_etiquetees }}</td>
                    <td>{{ $line->bouteilles_non_etiquetees > 0 ? ($line->raison_non_etiquetage ?: '-') : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>TOTAL</td>
                <td class="text-right">{{ $report->total_bouteilles }}</td>
                <td class="text-right">{{ $L::formatQty($report->total_volume_litres, 'L') }}</td>
                <td class="text-right rose">{{ $report->total_cassees }}</td>
                <td class="text-right green">{{ $report->total_etiquetees }}</td>
                <td class="text-right amber">{{ $report->total_non_etiquetees }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <!-- Matières premières par variante -->
    <div class="section-title">Matières premières utilisées</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 22%;">Variante</th>
                <th>Matières premières et quantités</th>
                <th class="text-right" style="width: 12%;">Brix</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report->lines as $line)
                <tr>
                    <td style="font-weight: bold; color: {{ $colors[$line->variante] ?? '#111827' }};">{{ $line->label }}</td>
                    <td>{{ collect($line->ingredients_utilises)->map(fn ($i) => $i['label'] . ' : ' . $L::formatQty($i['value'], $i['unit']))->implode('   |   ') }}</td>
                    <td class="text-right">{{ $line->brix !== null ? $L::formatQty($line->brix, '°B') : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        @if(count($report->total_matieres_premieres))
            <tfoot>
                <tr>
                    <td>CONSOMMATION TOTALE</td>
                    <td colspan="2">{{ collect($report->total_matieres_premieres)->map(fn ($m) => $m['label'] . ' : ' . $L::formatQty($m['value'], $m['unit']))->implode('   |   ') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <!-- Matériel -->
    <div class="section-title">Matériel (début & fin de journée)</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Matériel</th>
                <th class="text-right">Au départ</th>
                <th class="text-right">À la fin</th>
                <th class="text-right">Manquant(e)s</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="font-weight: bold;">Tamis</td>
                <td class="text-right">{{ $report->tamis_debut }}</td>
                <td class="text-right">{{ $report->tamis_fin }}</td>
                <td class="text-right {{ $report->manque_tamis > 0 ? 'rose' : 'green' }}" style="font-weight: bold;">{{ $report->manque_tamis }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Bassines</td>
                <td class="text-right">{{ $report->bassines_debut }}</td>
                <td class="text-right">{{ $report->bassines_fin }}</td>
                <td class="text-right {{ $report->manque_bassines > 0 ? 'rose' : 'green' }}" style="font-weight: bold;">{{ $report->manque_bassines }}</td>
            </tr>
        </tbody>
    </table>
    @if($report->notes_materiel)
        <div style="font-size: 9px; margin-top: 4px;"><strong>Observations matériel :</strong> {{ $report->notes_materiel }}</div>
    @endif

    @if($report->notes)
        <div style="margin-top: 10px;">
            <div style="font-weight: bold; font-size: 9px; text-transform: uppercase; color: #4b5563; margin-bottom: 3px;">Observations :</div>
            <div style="background-color: #f3f4f6; padding: 6px 10px; font-size: 9px; border: 1px solid #e5e7eb;">{{ $report->notes }}</div>
        </div>
    @endif

    <table class="signatures">
        <tr>
            <td>
                Responsable Production des Jus
                <div class="sig-line"></div>
                <span style="font-size: 8px; color: #6b7280; font-style: italic;">{{ $report->user->name ?? 'Signature' }}</span>
            </td>
            <td>
                La Direction Générale (DG)
                <div class="sig-line"></div>
                <span style="font-size: 8px; color: #6b7280; font-style: italic;">Visa & Accord</span>
            </td>
        </tr>
    </table>

</body>
</html>
