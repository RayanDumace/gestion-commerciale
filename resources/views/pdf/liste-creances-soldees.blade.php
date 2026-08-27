<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Créances Soldées</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header { text-align: center; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #10b981; }
        .header h1 { font-size: 14px; color: #059669; margin-bottom:  3px; }
        .header .date { font-size: 8px; color: #6b7280; }
        .statistiques { display: table; width: 100%; margin-bottom: 6px; }
        .stat-box { display: table-cell; width: 25%; padding: 5px; text-align: center; border: 1px solid #e5e7eb; background: #f9fafb; }
        .stat-box .label { font-size: 8px; color: #6b7280; margin-bottom: 3px; }
        .stat-box .value { font-size: 8px; font-weight: bold; color: #1f2937; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 6px; }
        thead { background: #10b981; color: white; }
        thead th { padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: none; }
        tbody tr { border-bottom: 0.5px solid #e5e7eb; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 5px; font-size: 7px; border: none; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totaux-finaux { background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 1px solid #10b981; border-radius: 3px; padding: 5px; margin-top:  3px; }
        .totaux-finaux h3 { font-size: 8px; color: #059669; margin-bottom: 4px; }
        .totaux-row { display: table; width: 100%; margin: 3px 0; }
        .totaux-label { display: table-cell; font-size: 8px; font-weight: bold; color: #059669; text-align: right; padding-right: 15px; width: 70%; }
        .totaux-value { display: table-cell; font-size: 8px; font-weight: bold; color: #1f2937; text-align: right; width: 30%; }
        .total-final { font-size: 11px !important; color: #059669 !important; padding-top: 5px; border-top: 1px solid #10b981; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'LISTE DES CRÉANCES SOLDÉES', 'document_code' => null])

    <div class="header">
        <h1>✅ LISTE DES CRÉANCES SOLDÉES</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <div class="statistiques">
        <div class="stat-box">
            <div class="label">Total Soldées</div>
            <div class="value">{{ $statistiques['total_creances'] ?? count($creances ?? []) }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Montant Total</div>
            <div class="value" style="color: #059669;">{{ number_format($statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="stat-box">
            <div class="label">Délai Moyen</div>
            <div class="value" style="color: #3b82f6;">{{ $statistiques['delai_moyen_reglement'] ?? 0 }} jours</div>
        </div>
        <div class="stat-box">
            <div class="label">Taux Recouvrement</div>
            <div class="value" style="color: #10b981;">{{ $statistiques['taux_recouvrement'] ?? 100 }}%</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 3%;">#</th>
                <th style="width: 14%;">Client</th>
                <th style="width: 12%;">N° Facture</th>
                <th style="width: 9%;">Date Fact.</th>
                <th style="width: 9%;">Date Échéance</th>
                <th style="width: 11%;" class="text-right">Montant Initial</th>
                <th style="width: 9%;">Date Soldé</th>
                <th style="width: 10%;" class="text-center">Délai Règlement</th>
                <th style="width: 8%;" class="text-center">Nb Paiements</th>
                <th style="width: 15%;">Observations</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse($creances as $creance)
            <tr>
                <td class="text-center">{{ $index++ }}</td>
                <td>{{ $creance['client_nom'] ?? 'N/A' }}</td>
                <td>{{ $creance['numero_facture'] ?? 'N/A' }}</td>
                <td>
                    @if(isset($creance['date_facture']) && $creance['date_facture'] !== 'N/A')
                        @php
                            try {
                                $dateFacture = \Carbon\Carbon::parse($creance['date_facture']);
                                echo $dateFacture->format('d/m/Y');
                            } catch (\Exception $e) {
                                echo $creance['date_facture'];
                            }
                        @endphp
                    @else
                        N/A
                    @endif
                </td>
                <td>
                    @if(isset($creance['date_echeance']) && $creance['date_echeance'] !== 'N/A')
                        @php
                            try {
                                $dateEcheance = \Carbon\Carbon::parse($creance['date_echeance']);
                                echo $dateEcheance->format('d/m/Y');
                            } catch (\Exception $e) {
                                echo $creance['date_echeance'];
                            }
                        @endphp
                    @else
                        N/A
                    @endif
                </td>
                <td class="text-right" style="font-weight: bold;">{{ number_format($creance['montant_initial'] ?? 0, 0, ',', ' ') }} FCFA</td>
                <td>
                    @if(isset($creance['date_solde']) && $creance['date_solde'] !== 'N/A')
                        @php
                            try {
                                $dateSolde = \Carbon\Carbon::parse($creance['date_solde']);
                                echo $dateSolde->format('d/m/Y');
                            } catch (\Exception $e) {
                                echo $creance['date_solde'];
                            }
                        @endphp
                    @else
                        N/A
                    @endif
                </td>
                <td class="text-center" style="font-weight: bold; color: #059669;">{{ $creance['delai_reglement'] ?? 0 }} jours</td>
                <td class="text-center">{{ $creance['nombre_paiements'] ?? 1 }}</td>
                <td style="font-size: 6px;">{{ Str::limit($creance['observations'] ?? '-', 30) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="10" style="text-align: center; padding: 20px; color: #6b7280;">
                    Aucune créance soldée trouvée avec les filtres appliqués
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totaux-finaux">
        <h3>📊 RÉCAPITULATIF</h3>
        <div class="totaux-row">
            <div class="totaux-label">Nombre total de créances soldées :</div>
            <div class="totaux-value">{{ $statistiques['total_creances'] ?? count($creances ?? []) }}</div>
        </div>
        <div class="totaux-row">
            <div class="totaux-label">Montant total soldé :</div>
            <div class="totaux-value" style="color: #059669;">{{ number_format($statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="totaux-row">
            <div class="totaux-label">Délai moyen de règlement :</div>
            <div class="totaux-value">{{ $statistiques['delai_moyen_reglement'] ?? 0 }} jours</div>
        </div>
        <div class="totaux-row total-final">
            <div class="totaux-label">Taux de recouvrement :</div>
            <div class="totaux-value" style="color: #10b981;">{{ $statistiques['taux_recouvrement'] ?? 100 }}%</div>
        </div>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

