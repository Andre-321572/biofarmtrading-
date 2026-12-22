<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rebuts de pelage - Lot {{ $arrivage->bon_ref }}</title>
    <style>
        @page { margin: 0.5cm 1cm 2cm 1cm; }
        body { font-family: 'Helvetica', sans-serif; font-size: 9px; color: #333; line-height: 1.25; }
        .footer-bar { position: fixed; bottom: -1cm; left: 0; right: 0; background: #f8f8f8; border-top: 1.5px solid #000; padding: 5px 15px; height: 45px; text-align: center; }
        .footer-table { width: 100%; border-collapse: collapse; }
        .footer-left-info { width: 70%; font-size: 8px; line-height: 1.3; color: #000; font-family: 'Times', 'serif'; text-align: center; }
        .footer-right-certif { width: 30%; font-size: 7.5px; vertical-align: middle; border-left: 1px solid #999; padding-left: 10px; font-family: 'Times', 'serif'; }
        .header-container { width: 100%; position: relative; height: 100px; margin-top: 5px; margin-bottom: 5px; }
        .logo-box { position: absolute; left: 0; top: 0; }
        .logo { width: 75px; }
        .header-center { text-align: center; width: 100%; }
        .company-name { font-size: 24px; font-weight: 900; letter-spacing: 4px; margin-top: 5px; color: #00a651; }
        .company-desc { font-size: 7.5px; color: #555; margin-bottom: 8px; font-style: italic; }
        .header-separator { border-top: 1.5px solid #000; margin: 2px 0; width: 100%; }
        .document-title { font-size: 13px; font-weight: bold; padding: 4px 0; margin: 2px auto; width: 90%; text-transform: uppercase; }
        .bon-info { position: absolute; right: 0; top: 0; text-align: right; }
        .bon-label { font-size: 8px; color: #999; font-weight: bold; text-transform: uppercase; margin-bottom: 2px; }
        .bon-date { font-size: 11px; font-weight: bold; color: #000; }
        .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; border: 1.5px solid #333; }
        .info-grid td { border: 1px solid #999; padding: 3px 6px; }
        .info-label { font-weight: bold; text-transform: uppercase; font-size: 7.5px; background-color: #f0f0f0; width: 18%; }
        .info-value { font-weight: bold; color: #000; font-size: 9px; width: 32%; }
        .title-bar { background-color: #34495e; color: white; text-align: center; font-weight: bold; padding: 5px; letter-spacing: 6px; text-transform: uppercase; font-size: 10px; }
        .weights { width: 100%; border-collapse: collapse; }
        .weights th { background-color: #f2f2f2; border: 1px solid #34495e; padding: 4px; font-size: 7.5px; text-transform: uppercase; }
        .weights td { border: 1px solid #ddd; padding: 3px 5px; font-size: 8.5px; }
        .weight-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .weight-table th { background-color: #f2f2f2; border: 1px solid #34495e; padding: 3px; font-size: 7.5px; text-align: center; text-transform: uppercase; }
        .weight-table td { border: 1px solid #ddd; padding: 2px 3px; text-align: center; height: 12px; font-size: 8px; }
        .weight-table .index-col { font-weight: bold; color: #2980b9; background-color: #fbfbfb; border-left: 1px solid #ccc; }
        .weight-table .poids-col { font-weight: bold; }
        .total-row td { background-color: #34495e; color: white; font-weight: bold; border: 1px solid #34495e; padding: 3px; }
        .day-row td { background-color: #e8f5e9; font-weight: bold; color: #1b5e20; border: 1px solid #c8e6c9; }
        .summary-table { width: 100%; border-collapse: collapse; margin-top: 10px; border: 2.5px solid #34495e; }
        .summary-label { background-color: #f8f8f8; padding: 8px 10px; font-weight: bold; text-transform: uppercase; font-size: 10px; width: 65%; border-right: 1px solid #34495e; border-bottom: 1px solid #ccc; }
        .summary-value { padding: 8px 10px; font-weight: bold; font-size: 14px; text-align: right; border-bottom: 1px solid #ccc; }
        .signature-table { width: 100%; margin-top: 25px; border-collapse: collapse; }
        .signature-table td { width: 50%; text-align: center; font-size: 9px; font-weight: bold; vertical-align: top; }
        .sig-line { margin-top: 45px; border-bottom: 1px solid #999; width: 170px; margin-left: auto; margin-right: auto; }
        .r { text-align: right; }
        .c { text-align: center; }
    </style>
</head>
<body>
    <div class="footer-bar">
        <table class="footer-table">
            <tr>
                <td class="footer-left-info">
                    BIO FARM TRADING RCCM : TG-LOM 2019 B 1488 : NIF 1001469316 : Capital 10 000 000 de FCFA.<br>
                    Noépé_Baka Kondji. Rue derière EPP Noépé Tél.: (+228) 92 02 01 10 .<br>
                    E-mail: tbiofarm@gmail.com //// www.biofarmtogo.com
                </td>
                <td class="footer-right-certif">
                    Produits bios Certifiés Par<br>Ecocert S.A.S<br>TG - BIO - 154
                </td>
            </tr>
        </table>
    </div>

    <div class="header-container">
        <div class="logo-box"><img src="{{ public_path('images/logo.jpg') }}" class="logo"></div>
        <div class="header-center">
            <div class="company-name">BIO FARM TRADING</div>
            <div class="company-desc">Production-Transformation-Commercialisation de produits agricoles biologiques</div>
            <div class="header-separator"></div>
            <div class="document-title">FICHE DES REBUTS DE PELAGE — LOT N° {{ $arrivage->bon_ref }}</div>
            <div class="header-separator"></div>
        </div>
        <div class="bon-info">
            <div class="bon-label">Édité le</div>
            <div class="bon-date">{{ now()->format('d/m/Y') }}</div>
        </div>
    </div>

    <table class="info-grid">
        <tr>
            <td class="info-label">N° de lot</td>
            <td class="info-value">{{ $arrivage->bon_ref }}</td>
            <td class="info-label">Date d'arrivage</td>
            <td class="info-value">{{ $arrivage->date_arrivage->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="info-label">Fruit</td>
            <td class="info-value">{{ $arrivage->fruit_label }}</td>
            <td class="info-label">Préfecture / Zone</td>
            <td class="info-value">{{ $arrivage->zone_provenance }}</td>
        </tr>
        <tr>
            <td class="info-label">Chauffeur</td>
            <td class="info-value">{{ $arrivage->chauffeur }}</td>
            <td class="info-label">Matricule camion</td>
            <td class="info-value">{{ $arrivage->matricule_camion }}</td>
        </tr>
        <tr>
            <td class="info-label">Poids de l'arrivage</td>
            <td class="info-value">{{ number_format($summary['poids_arrivage'], 2, ',', ' ') }} kg</td>
            <td class="info-label">Période de pelage</td>
            <td class="info-value">
                @if($summary['nb_pesees'] > 0)
                    du {{ $arrivage->peelingWastes->first()->date_pelage->format('d/m/Y') }} au {{ $arrivage->peelingWastes->last()->date_pelage->format('d/m/Y') }}
                @else
                    -
                @endif
            </td>
        </tr>
    </table>

    <div class="title-bar">Relevé de poids des rebuts</div>

    @php
        // Même présentation que le bon d'arrivage : 5 colonnes N° / Poids, total « T » par colonne
        $pesees = $arrivage->peelingWastes->values();
        $numCols = 5;
        $rowsPerCol = max(10, (int) ceil($pesees->count() / $numCols));
    @endphp
    <table class="weight-table">
        <thead>
            <tr>
                @for($c = 0; $c < $numCols; $c++)
                    <th style="width: 6%;">N°</th><th style="width: 14%;">Poids</th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $rowsPerCol; $i++)
                <tr>
                    @for($c = 0; $c < $numCols; $c++)
                        @php $idx = $i + $c * $rowsPerCol; @endphp
                        <td class="index-col">{{ isset($pesees[$idx]) ? str_pad($idx + 1, 3, '0', STR_PAD_LEFT) : '' }}</td>
                        <td class="poids-col">{{ isset($pesees[$idx]) ? number_format($pesees[$idx]->poids_kg, 2, ',', ' ') : '—' }}</td>
                    @endfor
                </tr>
            @endfor
            <tr class="total-row">
                @for($c = 0; $c < $numCols; $c++)
                    <td>T</td><td>{{ number_format($pesees->slice($c * $rowsPerCol, $rowsPerCol)->sum('poids_kg'), 2, ',', ' ') }}</td>
                @endfor
            </tr>
        </tbody>
    </table>

    @if($summary['par_jour']->count() > 0)
        <table class="weights" style="margin-top: 8px;">
            <thead>
                <tr>
                    <th style="width: 30%;">Jour de pelage</th>
                    <th style="width: 20%;">Pesées (N°)</th>
                    <th style="width: 20%;">Poids (kg)</th>
                    <th>Observation</th>
                </tr>
            </thead>
            <tbody>
                @php $num = 0; @endphp
                @foreach($summary['par_jour'] as $jour => $peseesJour)
                    @php $debut = $num + 1; $num += $peseesJour->count(); @endphp
                    <tr class="day-row">
                        <td class="c">{{ \Carbon\Carbon::parse($jour)->format('d/m/Y') }}</td>
                        <td class="c">{{ $peseesJour->count() }} ({{ str_pad($debut, 3, '0', STR_PAD_LEFT) }}{{ $peseesJour->count() > 1 ? ' à ' . str_pad($num, 3, '0', STR_PAD_LEFT) : '' }})</td>
                        <td class="r">{{ number_format($peseesJour->sum('poids_kg'), 2, ',', ' ') }}</td>
                        <td>{{ $peseesJour->pluck('observation')->filter()->unique()->implode(' ; ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="summary-table">
        <tr>
            <td class="summary-label">Poids total des rebuts de pelage du lot :</td>
            <td class="summary-value">{{ number_format($summary['total_rebuts'], 2, ',', ' ') }} kg</td>
        </tr>
        <tr>
            <td class="summary-label">Taux de rebuts (rebuts / poids de l'arrivage) :</td>
            <td class="summary-value">{{ number_format($summary['taux'], 1, ',', ' ') }} %</td>
        </tr>
        <tr>
            <td class="summary-label" style="border-bottom: none;">Nombre de pesées :</td>
            <td class="summary-value" style="border-bottom: none;">{{ $summary['nb_pesees'] }} sur {{ $summary['par_jour']->count() }} jour(s)</td>
        </tr>
    </table>

    <table class="signature-table">
        <tr>
            <td>Le Responsable Arrivage<div class="sig-line"></div></td>
            <td>La Direction Générale (DG)<div class="sig-line"></div></td>
        </tr>
    </table>
</body>
</html>
