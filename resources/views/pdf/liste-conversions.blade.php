<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Conversions Bordereau → Facture</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header { text-align: center; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #3b82f6; }
        .header h1 { font-size: 14px; color: #1e40af; margin-bottom:  3px; }
        .header .date { font-size: 8px; color: #6b7280; }
        .note-temporaire { background: #fef3c7; border: 1px solid #f59e0b; border-radius: 3px; padding: 5px; margin-bottom: 6px; }
        .note-temporaire h3 { font-size: 8px; color: #d97706; margin-bottom:  3px; }
        .note-temporaire p { font-size: 8px; color: #1f2937; white-space: pre-wrap; }
        .statistiques { display: table; width: 100%; margin-bottom: 6px; }
        .stat-box { display: table-cell; width: 50%; padding: 5px; text-align: center; border: 1px solid #e5e7eb; background: #f9fafb; }
        .stat-box .label { font-size: 8px; color: #6b7280; margin-bottom: 3px; }
        .stat-box .value { font-size: 8px; font-weight: bold; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; border: none; }
        thead { background: #3b82f6; color: white; }
        thead th { padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: none; }
        tbody tr { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 5px; font-size: 7px; border: none; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 1px 3px; border-radius: 3px; font-size: 7px; font-weight: bold; }
        .badge-reussie { background: #d1fae5; color: #065f46; }
        .totaux-finaux { background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1px solid #3b82f6; border-radius: 3px; padding: 5px; margin-top:  3px; }
        .totaux-finaux h3 { font-size: 8px; color: #1e40af; margin-bottom: 4px; }
        .totaux-row { display: table; width: 100%; margin: 3px 0; }
        .totaux-label { display: table-cell; font-size: 8px; font-weight: bold; color: #1e40af; text-align: right; padding-right: 15px; width: 70%; }
        .totaux-value { display: table-cell; font-size: 8px; font-weight: bold; color: #1f2937; text-align: right; width: 30%; }
        .total-final { font-size: 11px !important; color: #1e40af !important; padding-top: 5px; border-top: 1px solid #3b82f6; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 7px; color: #6b7280; padding: 5px; border-top: 1px solid #e5e7eb; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'LISTE DES CONVERSIONS', 'document_code' => null])

    <div class="header">
        <h1>🔄 HISTORIQUE DES CONVERSIONS BORDEREAU → FACTURE</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    @if($note)
    <div class="note-temporaire">
        <h3>📝 NOTE :</h3>
        <p>{{ $note }}</p>
    </div>
    @endif

    <div class="statistiques">
        <div class="stat-box">
            <div class="label">Total Conversions</div>
            <div class="value">{{ $statistiques['total'] }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Montant Total</div>
            <div class="value" style="color: #059669;">{{ number_format($statistiques['montant_total'], 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 3%;">#</th>
                <th style="width: 15%;">N° Bordereau</th>
                <th style="width: 10%;">Date BL</th>
                <th style="width: 15%;">Facture Créée</th>
                <th style="width: 10%;">Date Fact.</th>
                <th style="width: 22%;">Client</th>
                <th style="width: 10%;">Date Conv.</th>
                <th style="width: 10%;" class="text-right">Montant TTC</th>
                <th style="width: 5%;" class="text-center">Statut</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse($conversions as $conversion)
            <tr>
                <td class="text-center">{{ $index++ }}</td>
                <td>{{ $conversion['numero_bordereau'] }}</td>
                <td>{{ $conversion['date_bordereau'] }}</td>
                <td>{{ $conversion['facture_creee'] }}</td>
                <td>{{ $conversion['date_facture'] }}</td>
                <td>{{ $conversion['client'] }}</td>
                <td>{{ $conversion['date_conversion'] }}</td>
                <td class="text-right" style="font-weight: bold;">{{ number_format($conversion['montant_ttc'], 0, ',', ' ') }} FCFA</td>
                <td class="text-center">
                    <span class="badge badge-{{ $conversion['statut'] }}">
                        {{ ucfirst($conversion['statut']) }}
                    </span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align: center; padding: 20px; color: #6b7280;">
                    Aucune conversion trouvée avec les filtres appliqués
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totaux-finaux">
        <h3>💰 TOTAUX</h3>
        <div class="totaux-row total-final">
            <div class="totaux-label">MONTANT TOTAL :</div>
            <div class="totaux-value">{{ number_format($statistiques['montant_total'], 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

