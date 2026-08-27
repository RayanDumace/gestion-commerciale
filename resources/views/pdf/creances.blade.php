<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Créances</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0; }
        thead { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; }
        thead th { padding: 2px 3px; text-align: left; font-size: 7px; font-weight: bold; border: 1px solid #000; }
        tbody tr { border-bottom: 1px solid #e5e7eb; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 2px; font-size: 7px; border: 1px solid #000; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .stats-section { background: #eff6ff; border: 1px solid #3b82f6; padding: 2px 4px; margin: 4px 0; }
        .stats-row { display: table; width: 100%; margin-bottom: 2px; font-size: 7px; }
        .stats-label { display: table-cell; width: 70%; font-weight: 600; color: #1e40af; }
        .stats-value { display: table-cell; width: 30%; text-align: right; font-weight: bold; }
        .badge { padding: 2px 4px; border-radius: 3px; font-size: 6px; font-weight: bold; display: inline-block; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-info { background: #dbeafe; color: #1e40af; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'GESTION DES CRÉANCES', 'document_code' => $code_document ?? 'CREANCES-' . date('YmdHis'), 'entreprise' => $entreprise])

    <!-- Statistiques globales -->
    <div class="stats-section">
        <h3 style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom: 4px;">📊 RÉSUMÉ DES CRÉANCES</h3>
        <div class="stats-row">
            <span class="stats-label">Total Créances:</span>
            <span class="stats-value">{{ number_format($stats['total_creances'] ?? 0, 0, ',', ' ') }} FCFA</span>
        </div>
        <div class="stats-row">
            <span class="stats-label">Nombre de Factures:</span>
            <span class="stats-value">{{ $stats['nombre_factures'] ?? 0 }}</span>
        </div>
        <div class="stats-row">
            <span class="stats-label">À Venir (7 jours):</span>
            <span class="stats-value">{{ number_format($stats['a_venir_7j'] ?? 0, 0, ',', ' ') }} FCFA</span>
        </div>
        <div class="stats-row">
            <span class="stats-label">En Retard:</span>
            <span class="stats-value">{{ number_format($stats['en_retard'] ?? 0, 0, ',', ' ') }} FCFA</span>
        </div>
        <div class="stats-row">
            <span class="stats-label">Recouvrement:</span>
            <span class="stats-value">{{ number_format($stats['recouvrement'] ?? 0, 0, ',', ' ') }} FCFA</span>
        </div>
    </div>

    <!-- Informations de filtrage -->
    @if(!empty($filtres))
    <div style="margin: 4px 0; padding: 3px 6px; background: #f9fafb; border-left: 2px solid #6b7280; font-size: 7px;">
        <strong>Filtres appliqués:</strong>
        @if($filtres['code_facture'] ?? false) Code: {{ $filtres['code_facture'] }} | @endif
        @if($filtres['client_nom'] ?? false) Client: {{ $filtres['client_nom'] }} | @endif
        @if($filtres['statut'] ?? false) Statut: {{ $filtres['statut'] }} | @endif
        @if($filtres['date_debut'] ?? false) Du: {{ $filtres['date_debut'] }} @endif
        @if($filtres['date_fin'] ?? false) Au: {{ $filtres['date_fin'] }} @endif
    </div>
    @endif

    <h4 style="margin: 4px 0 3px; color: #3b82f6; font-size: 8px; font-weight: bold;">📋 LISTE DES ÉCHÉANCES</h4>
    
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
        <thead>
            <tr style="background-color: #3b82f6; color: white;">
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 15%;">Client</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 12%;">Code</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 13%;">Facture</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: center; width: 10%;">Date Facture</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: center; width: 10%;">Échéance</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 12%;">Montant TTC</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 10%;">Reste à Payer</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: center; width: 8%;">Jours</th>
                <th style="padding: 2px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: center; width: 10%;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse(($creances ?? []) as $creance)
            <tr style="{{ $index % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                <td style="padding: 2px; border: 1px solid #000; font-size: 7px;"><strong>{{ $creance['client_nom'] ?? 'N/A' }}</strong></td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 6px; text-align: center;">{{ $creance['client_code'] ?? 'N/A' }}</td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 7px;">{{ $creance['numero_facture'] ?? 'N/A' }}</td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 6px; text-align: center;">{{ $creance['date_facture'] ?? 'N/A' }}</td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 6px; text-align: center;">{{ $creance['date_echeance'] ?? 'N/A' }}</td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold;">{{ number_format($creance['montant_ttc'] ?? 0, 0, ',', ' ') }} F</td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold; color: {{ ($creance['reste_a_payer'] ?? 0) > 0 ? '#dc2626' : '#16a34a' }};">{{ number_format($creance['reste_a_payer'] ?? 0, 0, ',', ' ') }} F</td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 6px; text-align: center; color: {{ ($creance['jours_retard'] ?? 0) > 0 ? '#dc2626' : '#16a34a' }};">
                    @if(($creance['jours_retard'] ?? 0) > 0)
                        <strong>-{{ $creance['jours_retard'] }}</strong>
                    @else
                        +{{ $creance['jours_restants'] ?? 0 }}
                    @endif
                </td>
                <td style="padding: 2px; border: 1px solid #000; font-size: 6px; text-align: center;">
                    @php
                        $statut = strtoupper($creance['statut'] ?? 'N/A');
                        $badgeClass = 'badge-info';
                        if ($statut === 'À VENIR') $badgeClass = 'badge-info';
                        elseif ($statut === 'EN RETARD') $badgeClass = 'badge-danger';
                        elseif ($statut === 'RECOUVREMENT') $badgeClass = 'badge-warning';
                        elseif ($statut === 'SOLDÉ') $badgeClass = 'badge-success';
                    @endphp
                    <span class="badge {{ $badgeClass }}">{{ $statut }}</span>
                </td>
            </tr>
            @php $index++; @endphp
            @empty
            <tr><td colspan="9" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucune créance trouvée</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- Total -->
    <div style="margin-top: 4px; padding: 2px 4px; background: #eff6ff; border: 1px solid #3b82f6; text-align: right;">
        <span style="font-size: 7px; font-weight: bold; color: #1e40af;">
            Total: {{ count($creances ?? []) }} échéance(s) | 
            Montant total: {{ number_format(array_sum(array_column($creances ?? [], 'montant_ttc')), 0, ',', ' ') }} FCFA
        </span>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

