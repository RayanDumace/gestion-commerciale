<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créances du Client {{ $client->nom }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header { text-align: center; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #3b82f6; }
        .header h1 { font-size: 14px; color: #1e40af; margin-bottom: 2px; }
        .header .subtitle { font-size: 8px; color: #6b7280; margin-top: 2px; }
        .header .date { font-size: 7px; color: #6b7280; }
        .client-info { background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1px solid #3b82f6; border-radius: 3px; padding: 5px; margin-bottom: 6px; }
        .client-info h2 { font-size: 8px; color: #1e40af; margin-bottom: 3px; font-weight: bold; }
        .client-info p { font-size: 7px; color: #374151; margin: 1px 0; }
        .statistiques { display: table; width: 100%; margin-bottom: 6px; }
        .stat-box { display: table-cell; width: 33.33%; padding: 5px; text-align: center; border: 1px solid #e5e7eb; background: #f9fafb; }
        .stat-box .label { font-size: 7px; color: #6b7280; margin-bottom: 2px; }
        .stat-box .value { font-size: 8px; font-weight: bold; color: #1f2937; }
        table { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 6px; }
        thead { background: #3b82f6; color: white; }
        thead th { padding: 2px 1px; text-align: left; font-size: 7px; font-weight: bold; border: none; }
        tbody tr { border-bottom: 0.5px solid #e5e7eb; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 5px; font-size: 6px; border: none; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 1px 3px; border-radius: 2px; font-size: 6px; font-weight: bold; }
        .badge-a-venir { background: #d1fae5; color: #065f46; }
        .badge-retard { background: #fecaca; color: #991b1b; }
        .totaux-finaux { background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1px solid #3b82f6; border-radius: 3px; padding: 5px; margin-top:  3px; }
        .totaux-finaux h3 { font-size: 8px; color: #1e40af; margin-bottom: 4px; }
        .totaux-row { display: table; width: 100%; margin: 2px 0; }
        .totaux-label { display: table-cell; font-size: 8px; font-weight: bold; color: #1e40af; text-align: right; padding-right: 10px; width: 70%; }
        .totaux-value { display: table-cell; font-size: 8px; font-weight: bold; color: #1f2937; text-align: right; width: 30%; }
        .total-final { font-size: 9px !important; color: #1e40af !important; padding-top: 3px; border-top: 1px solid #3b82f6; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'CRÉANCES CLIENT', 'document_code' => null])

    <div class="header">
        <h1>📊 CRÉANCES DE {{ strtoupper($client->nom) }}</h1>
        <p class="subtitle">Code client: {{ $client->code }}</p>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <div class="client-info">
        <h2>👤 Informations Client</h2>
        <p><strong>Nom:</strong> {{ $client->nom }}</p>
        <p><strong>Code:</strong> {{ $client->code }}</p>
        @if($client->type_client)
        <p><strong>Type:</strong> {{ ucfirst($client->type_client) }}</p>
        @endif
        @if($client->telephone)
        <p><strong>Téléphone:</strong> {{ $client->telephone }}</p>
        @endif
        @if($client->email)
        <p><strong>Email:</strong> {{ $client->email }}</p>
        @endif
    </div>

    <div class="statistiques">
        <div class="stat-box">
            <div class="label">Délai Échéance</div>
            <div class="value" style="color: #3b82f6;">{{ $statistiques['delai_echeance'] ?? 0 }} jours</div>
        </div>
        <div class="stat-box">
            <div class="label">Échéances Actives</div>
            <div class="value" style="color: #059669;">{{ $statistiques['echeances_actives'] ?? 0 }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Montant Total</div>
            <div class="value" style="color: #dc2626;">{{ number_format($statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Facture</th>
                <th style="width: 10%;">Date Facture</th>
                <th style="width: 10%;">Date Échéance</th>
                <th style="width: 12%;" class="text-right">Montant TTC</th>
                <th style="width: 12%;" class="text-right">Avance</th>
                <th style="width: 12%;" class="text-right">Reste à Payer</th>
                <th style="width: 10%;" class="text-center">Jours</th>
                <th style="width: 10%;" class="text-center">Statut</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse($creances as $creance)
            <tr>
                <td style="font-weight: bold;">{{ $creance['numero_facture'] ?? 'N/A' }}</td>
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
                <td class="text-right" style="font-weight: bold;">{{ number_format($creance['montant_ttc'] ?? 0, 0, ',', ' ') }} FCFA</td>
                <td class="text-right" style="font-weight: bold; color: #059669;">{{ number_format(($creance['montant_ttc'] ?? 0) - ($creance['reste_a_payer'] ?? 0), 0, ',', ' ') }} FCFA</td>
                <td class="text-right" style="font-weight: bold; color: #dc2626;">{{ number_format($creance['reste_a_payer'] ?? 0, 0, ',', ' ') }} FCFA</td>
                <td class="text-center">
                    @if(($creance['jours_retard'] ?? 0) > 0)
                        <span style="color: #dc2626; font-weight: bold;">+{{ $creance['jours_retard'] }}</span>
                    @else
                        <span style="color: #059669;">{{ $creance['jours_restants'] ?? 0 }}</span>
                    @endif
                </td>
                <td class="text-center">
                    <span class="badge badge-{{ ($creance['jours_retard'] ?? 0) > 0 ? 'retard' : 'a-venir' }}">
                        @if(($creance['jours_retard'] ?? 0) > 0)
                            En retard
                        @else
                            À venir
                        @endif
                    </span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px; color: #6b7280;">
                    Aucune créance trouvée pour ce client
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="totaux-finaux">
        <h3>💰 RÉCAPITULATIF</h3>
        <div class="totaux-row">
            <div class="totaux-label">Nombre d'échéances actives :</div>
            <div class="totaux-value">{{ $statistiques['echeances_actives'] ?? 0 }}</div>
        </div>
        <div class="totaux-row">
            <div class="totaux-label">Montant total des factures :</div>
            <div class="totaux-value">{{ number_format($statistiques['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="totaux-row">
            <div class="totaux-label">Total avances payées :</div>
            <div class="totaux-value" style="color: #059669;">{{ number_format($statistiques['avance_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="totaux-row total-final">
            <div class="totaux-label">Reste à payer total :</div>
            <div class="totaux-value" style="color: #dc2626;">{{ number_format($statistiques['reste_total'] ?? 0, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

