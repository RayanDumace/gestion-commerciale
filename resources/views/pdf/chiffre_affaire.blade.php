<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Chiffre d'Affaires - ExcelTax Safe X-I</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .stats-box { display: inline-block; width: 48%; padding: 5px; margin: 4px 1%; background: #f9fafb; border: 1px solid #000; border-radius: 3px; vertical-align: top; }
        .stats-box h3 { font-size: 8px; color: #2563eb; margin-bottom:  3px; }
        .stats-value { font-size: 14px; font-weight: bold; color: #1f2937; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        @page { margin: 10mm 25mm 20mm 25mm; }
    </style>
</head>
<body>
@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleHeader = $entreprise->modele_header ?? 'classique';
    $modeleFooter = $entreprise->modele_footer ?? 'simple';
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (!in_array($modeleHeader, $headersDisponibles)) {
        $modeleHeader = 'classique';
    }
    if (!in_array($modeleFooter, $footersDisponibles)) {
        $modeleFooter = 'simple';
    }
@endphp

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'CHIFFRE D\'AFFAIRES', 'document_code' => $code_document ?? 'EXPORT-CA-' . date('Ymd'), 'entreprise' => $entreprise])
    
    @if(isset($stats))
    <div style="margin: 8px 0;">
        <div class="stats-box">
            <h3>CA Total HT</h3>
            <div class="stats-value">{{ number_format($stats['ca_total_ht'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="stats-box">
            <h3>CA Total TTC</h3>
            <div class="stats-value">{{ number_format($stats['ca_total_ttc'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>
    @endif
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 15%;">Période</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 20%;">Client</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 15%;">CA HT</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 15%;">TVA</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 15%;">CA TTC</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: center; width: 10%;">Factures</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Commercial</th>
                </tr>
            </thead>
            <tbody>
                @forelse($chiffres as $chiffre)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $chiffre->periode ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 8px;"><strong>{{ $chiffre->client ?? 'N/A' }}</strong></td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($chiffre->ca_ht ?? 0, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($chiffre->tva ?? 0, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold;">{{ number_format($chiffre->ca_ttc ?? 0, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: center;">{{ $chiffre->nb_factures ?? 0 }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $chiffre->commercial ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucune donnée trouvée</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
