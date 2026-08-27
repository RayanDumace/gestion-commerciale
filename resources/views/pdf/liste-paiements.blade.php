<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Paiements</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header { text-align: center; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #3b82f6; }
        .header h1 { font-size: 14px; color: #1e40af; margin-bottom:  3px; }
        .header .date { font-size: 8px; color: #6b7280; }
        .statistiques { display: table; width: 100%; margin-bottom: 6px; }
        .stat-box { display: table-cell; width: 25%; padding: 5px; text-align: center; border: 1px solid #e5e7eb; background: #f9fafb; }
        .stat-box .label { font-size: 8px; color: #6b7280; margin-bottom: 3px; }
        .stat-box .value { font-size: 8px; font-weight: bold; color: #1f2937; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 6px; }
        thead { background: #3b82f6; color: white; }
        thead th { padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: none; }
        tbody tr { border-bottom: 0.5px solid #e5e7eb; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 5px; font-size: 7px; border: none; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totaux-finaux { background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1px solid #3b82f6; border-radius: 3px; padding: 5px; margin-top:  3px; }
        .totaux-finaux h3 { font-size: 8px; color: #1e40af; margin-bottom: 4px; }
        .totaux-row { display: table; width: 100%; margin: 3px 0; }
        .totaux-label { display: table-cell; font-size: 8px; font-weight: bold; color: #1e40af; text-align: right; padding-right: 15px; width: 70%; }
        .totaux-value { display: table-cell; font-size: 8px; font-weight: bold; color: #1f2937; text-align: right; width: 30%; }
        .total-final { font-size: 11px !important; color: #1e40af !important; padding-top: 5px; border-top: 1px solid #3b82f6; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'LISTE DES PAIEMENTS', 'document_code' => null])

    <div class="header">
        <h1>💳 LISTE DES PAIEMENTS</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <div class="statistiques">
        <div class="stat-box">
            <div class="label">Total Paiements</div>
            <div class="value">{{ $statistiques['nombre_paiements'] ?? $statistiques['total_paiements'] ?? count($paiements ?? []) }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Montant Total</div>
            <div class="value" style="color: #059669;">{{ number_format($statistiques['montantTotal'] ?? $statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="stat-box">
            <div class="label">Moyenne</div>
            <div class="value" style="color: #3b82f6;">{{ number_format(($statistiques['montantTotal'] ?? $statistiques['montant_total'] ?? 0) / max(1, ($statistiques['nombre_paiements'] ?? $statistiques['total_paiements'] ?? count($paiements ?? []))), 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="stat-box">
            <div class="label">Période</div>
            <div class="value" style="color: #6b7280;">{{ $date_generation->format('d/m/Y') }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 12%;">Client</th>
                <th style="width: 12%;">N° Facture</th>
                <th style="width: 10%;">Date Paiement</th>
                <th style="width: 12%;" class="text-right">Montant</th>
                <th style="width: 15%;">Mode de Paiement</th>
                <th style="width: 12%;">Référence</th>
                <th style="width: 10%;">Type</th>
                <th style="width: 12%;" class="text-right">Reste après</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse($paiements as $paiement)
            <tr>
                <td class="text-center">{{ $index++ }}</td>
                <td>{{ $paiement['client_nom'] ?? 'N/A' }}</td>
                <td>{{ $paiement['facture_code'] ?? $paiement['numero_facture'] ?? 'N/A' }}</td>
                <td>
                    @if(isset($paiement['date_paiement']) && $paiement['date_paiement'] !== 'N/A')
                        @php
                            try {
                                $datePaiement = \Carbon\Carbon::parse($paiement['date_paiement']);
                                echo $datePaiement->format('d/m/Y');
                            } catch (\Exception $e) {
                                echo $paiement['date_paiement'];
                            }
                        @endphp
                    @else
                        N/A
                    @endif
                </td>
                <td class="text-right" style="font-weight: bold;">{{ number_format($paiement['montant'] ?? 0, 0, ',', ' ') }} FCFA</td>
                <td>{{ $paiement['mode_paiement'] ?? 'N/A' }}</td>
                <td>{{ $paiement['reference'] ?? '-' }}</td>
                <td class="text-center">
                    <span class="badge badge-{{ $paiement['type_paiement'] ?? 'paiement_partiel' }}">
                        {{ ucfirst(str_replace('_', ' ', $paiement['type_paiement'] ?? 'paiement partiel')) }}
                    </span>
                </td>
                <td class="text-right" style="font-weight: bold;">{{ number_format($paiement['reste_apres'] ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align: center; padding: 20px; color: #6b7280;">
                    Aucun paiement trouvé avec les filtres appliqués
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totaux-finaux">
        <h3>📊 RÉCAPITULATIF</h3>
        <div class="totaux-row">
            <div class="totaux-label">Nombre total de paiements :</div>
            <div class="totaux-value">{{ $statistiques['nombre_paiements'] ?? $statistiques['total_paiements'] ?? count($paiements ?? []) }}</div>
        </div>
        <div class="totaux-row">
            <div class="totaux-label">Montant total :</div>
            <div class="totaux-value" style="color: #059669;">{{ number_format($statistiques['montantTotal'] ?? $statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
        @if(isset($statistiques['par_mode']))
        <div class="totaux-row" style="margin-top:  3px;">
            <div class="totaux-label" style="font-size: 8px; color: #6b7280;">Paiements par mode de paiement :</div>
            <div class="totaux-value"></div>
        </div>
        @foreach($statistiques['par_mode'] as $mode)
        <div class="totaux-row" style="font-size: 8px;">
            <div class="totaux-label" style="padding-left: 20px;">{{ $mode['mode_paiement'] ?? 'N/A' }} :</div>
            <div class="totaux-value">{{ number_format($mode['montant_total'] ?? 0, 0, ',', ' ') }} FCFA ({{ $mode['nombre'] ?? 0 }})</div>
        </div>
        @endforeach
        @endif
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

