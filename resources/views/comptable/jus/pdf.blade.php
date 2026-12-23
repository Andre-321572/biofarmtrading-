<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bon de sortie de jus {{ $sortie->reference }}</title>
    @php $L = \App\Models\JuiceProductionLine::class; @endphp
    <style>
        @page { margin: 8mm; }
        body { font-family: 'Times New Roman', serif; font-size: 10pt; margin: 0; padding: 0; color: #000; }
        .header { display: table; width: 100%; border-bottom: 1px solid #000; padding-bottom: 5px; margin-bottom: 10px; }
        .logo-box { display: table-cell; width: 22%; vertical-align: middle; border-right: 1px solid #000; padding-right: 8px; text-align: center; }
        .title-box { display: table-cell; width: 78%; vertical-align: middle; padding-left: 10px; text-align: center; }
        h1 { color: #16a34a; font-size: 16pt; margin: 0; text-transform: uppercase; letter-spacing: 1px; font-weight: 900; line-height: 1; }
        .subtitle { font-size: 6pt; text-transform: uppercase; margin-top: 3px; font-weight: bold; }

        .doc-title { text-align: center; font-size: 12pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin: 4px 0 10px; }
        .date-row { text-align: right; margin-bottom: 6px; font-size: 9pt; }
        .info-row { margin-bottom: 5px; font-size: 10pt; }
        .label { font-weight: bold; text-decoration: underline; }
        .value { font-family: monospace; font-size: 11pt; font-weight: bold; text-transform: uppercase; }
        .small { font-size: 8pt; color: #444; }

        table { width: 100%; border-collapse: collapse; margin: 10px 0; border: 1px solid #000; }
        th, td { border: 1px solid #000; padding: 4px 5px; font-size: 9pt; }
        th { background-color: #f3f3f3; font-weight: bold; text-align: center; }
        .col-ref { width: 28px; text-align: center; }
        .col-desc { text-align: left; font-weight: bold; }
        .col-qty { width: 75px; text-align: center; font-weight: bold; font-family: monospace; font-size: 11pt; }
        .col-vol { width: 60px; text-align: center; }
        th.col-qty { font-family: 'Times New Roman', serif; font-size: 9pt; }
        .total td { background-color: #f3f3f3; font-weight: bold; }

        .observation { border: 1px solid #000; padding: 5px; font-size: 9pt; margin-bottom: 10px; }

        .footer { width: 100%; margin-top: 15px; page-break-inside: avoid; }
        .footer-cols { display: table; width: 100%; }
        .footer-col { display: table-cell; width: 50%; text-align: center; }
        .sign-title { font-weight: bold; text-decoration: underline; margin-bottom: 40px; font-size: 10pt; }
        .sign-line { border-bottom: 1px dashed #000; width: 70%; margin: 0 auto; }

        .legal { margin-top: 12px; border-top: 1px solid #000; padding-top: 3px; text-align: center; font-size: 6pt; color: #555; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo-box">
            <img src="{{ public_path('images/logo.jpg') }}" style="width: 90px; height: auto;">
        </div>
        <div class="title-box">
            <h1>Bio Farm Trading</h1>
            <div class="subtitle">Production - Transformation - Commercialisation des produits agricoles biologiques</div>
        </div>
    </div>

    <div class="doc-title">Bon de sortie de jus</div>

    <div class="date-row">
        <strong>Date :</strong> <span style="border-bottom: 1px dotted #000; padding: 0 15px;">{{ $sortie->date_sortie->format('d / m / Y') }}</span>
    </div>

    <div class="info-row">
        <span class="label">Bon de sortie N°</span> :
        <span class="value">{{ $sortie->numero_bon ?: $sortie->reference }}</span>
        @if($sortie->numero_bon)<span class="small">(réf. {{ $sortie->reference }})</span>@endif
    </div>
    <div class="info-row">
        <span class="label">Client/destination</span> :
        <span class="value">{{ $sortie->destination }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th class="col-ref">Réf.</th>
                <th class="col-desc">Description et désignation du produit</th>
                <th class="col-qty">Nombre de<br>bouteilles</th>
                <th class="col-vol">Volume</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sortie->lines as $i => $line)
                <tr>
                    <td class="col-ref">{{ $i + 1 }}</td>
                    <td class="col-desc">{{ $line->designation }}</td>
                    <td class="col-qty">{{ number_format($line->quantite, 0, ',', ' ') }}</td>
                    <td class="col-vol">{{ $L::formatQty($line->volume_litres, 'L') }}</td>
                </tr>
            @endforeach
            @for($i = 0; $i < max(0, 6 - $sortie->lines->count()); $i++)
                <tr>
                    <td class="col-ref"></td>
                    <td class="col-desc" style="height: 18px;"></td>
                    <td class="col-qty"></td>
                    <td class="col-vol"></td>
                </tr>
            @endfor
            <tr class="total">
                <td colspan="2" style="text-align: right;">TOTAL</td>
                <td class="col-qty">{{ number_format($sortie->total_bouteilles, 0, ',', ' ') }}</td>
                <td class="col-vol">{{ $L::formatQty($sortie->total_volume_litres, 'L') }}</td>
            </tr>
        </tbody>
    </table>

    @if($sortie->observation)
        <div class="observation"><strong>Observation :</strong> {{ $sortie->observation }}</div>
    @endif

    <div class="footer">
        <div class="footer-cols">
            <div class="footer-col">
                <div class="sign-title">Le comptable</div>
                <div class="sign-line"></div>
            </div>
            <div class="footer-col">
                <div class="sign-title">Reçu par (client / destination)</div>
                <div class="sign-line"></div>
            </div>
        </div>
    </div>

    <div class="legal">
        <strong>BIO FARM TRADING</strong> - Produits bios Certifiés Par Ecocert S.A.S<br>
        RCCM: TG-LOM 2019 B 1488 - NIF 1001469316
    </div>
</body>
</html>
