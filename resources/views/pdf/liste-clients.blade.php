<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Clients avec Créances</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header { text-align: center; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #8b5cf6; }
        .header h1 { font-size: 14px; color: #7c3aed; margin-bottom: 2px; }
        .header .date { font-size: 7px; color: #6b7280; }
        .statistiques { display: table; width: 100%; margin-bottom: 6px; }
        .stat-box { display: table-cell; width: 33.33%; padding: 5px; text-align: center; border: 1px solid #e5e7eb; background: #f9fafb; }
        .stat-box .label { font-size: 7px; color: #6b7280; margin-bottom: 2px; }
        .stat-box .value { font-size: 8px; font-weight: bold; color: #1f2937; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 6px; }
        thead { background: #8b5cf6; color: white; }
        thead th { padding: 2px 1px; text-align: left; font-size: 7px; font-weight: bold; border: none; }
        tbody tr { border-bottom: 0.5px solid #e5e7eb; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 5px; font-size: 6px; border: none; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 1px 3px; border-radius: 2px; font-size: 6px; font-weight: bold; }
        .badge-particulier { background: #dbeafe; color: #1e40af; }
        .badge-entreprise { background: #d1fae5; color: #065f46; }
        .badge-gouvernement { background: #fef3c7; color: #92400e; }
        .badge-autre { background: #e5e7eb; color: #374151; }
        .totaux-finaux { background: linear-gradient(135deg, #ede9fe 0%, #ddd6fe 100%); border: 1px solid #8b5cf6; border-radius: 3px; padding: 5px; margin-top:  3px; }
        .totaux-finaux h3 { font-size: 8px; color: #7c3aed; margin-bottom: 4px; }
        .totaux-row { display: table; width: 100%; margin: 2px 0; }
        .totaux-label { display: table-cell; font-size: 8px; font-weight: bold; color: #7c3aed; text-align: right; padding-right: 10px; width: 70%; }
        .totaux-value { display: table-cell; font-size: 8px; font-weight: bold; color: #1f2937; text-align: right; width: 30%; }
        .total-final { font-size: 9px !important; color: #7c3aed !important; padding-top: 3px; border-top: 1px solid #8b5cf6; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'LISTE DES CLIENTS', 'document_code' => null])

    <div class="header">
        <h1>👥 LISTE DES CLIENTS AVEC CRÉANCES</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <div class="statistiques">
        <div class="stat-box">
            <div class="label">Total Clients</div>
            <div class="value">{{ $statistiques['total_clients'] ?? count($clients ?? []) }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Échéances Actives</div>
            <div class="value" style="color: #8b5cf6;">{{ $statistiques['echeances_actives_total'] ?? 0 }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Montant Total</div>
            <div class="value" style="color: #059669;">{{ number_format($statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 25%;">Client</th>
                <th style="width: 15%;">Code</th>
                <th style="width: 15%;">Type</th>
                <th style="width: 12%;" class="text-center">Délai Échéance</th>
                <th style="width: 13%;" class="text-center">Échéances Actives</th>
                <th style="width: 15%;" class="text-right">Montant Total</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse($clients as $client)
            <tr>
                <td class="text-center">{{ $index++ }}</td>
                <td style="font-weight: bold;">{{ $client['nom'] ?? 'N/A' }}</td>
                <td style="color: #6b7280;">{{ $client['code'] ?? 'N/A' }}</td>
                <td>
                    <span class="badge badge-{{ strtolower($client['type_client'] ?? 'autre') }}">
                        {{ ucfirst($client['type_client'] ?? 'Autre') }}
                    </span>
                </td>
                <td class="text-center">{{ $client['delai_echeance'] ?? 0 }} jours</td>
                <td class="text-center">
                    <span style="font-weight: bold; color: #8b5cf6;">{{ $client['echeances_actives'] ?? 0 }}</span>
                </td>
                <td class="text-right" style="font-weight: bold; color: #059669;">{{ number_format($client['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align: center; padding: 20px; color: #6b7280;">
                    Aucun client trouvé avec les filtres appliqués
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totaux-finaux">
        <h3>📊 RÉCAPITULATIF</h3>
        <div class="totaux-row">
            <div class="totaux-label">Nombre total de clients :</div>
            <div class="totaux-value">{{ $statistiques['total_clients'] ?? count($clients ?? []) }}</div>
        </div>
        <div class="totaux-row">
            <div class="totaux-label">Total échéances actives :</div>
            <div class="totaux-value" style="color: #8b5cf6;">{{ $statistiques['echeances_actives_total'] ?? 0 }}</div>
        </div>
        <div class="totaux-row total-final">
            <div class="totaux-label">Montant total des créances :</div>
            <div class="totaux-value" style="color: #059669;">{{ number_format($statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
