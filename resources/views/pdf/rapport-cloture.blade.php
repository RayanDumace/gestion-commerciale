<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de Clôture Journalière - {{ $date }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header-doc { background: #e0f2fe; color: #0c4a6e; padding: 8px; margin: 0 0 12px 0; border-bottom: 2px solid #7dd3fc; }
        .header-doc table { width: 100%; border-collapse: collapse; }
        .header-doc td { vertical-align: top; padding: 5px; }
        .header-doc .entreprise-name { font-weight: 800; font-size: 18px; margin-bottom: 4px; color: #0c4a6e; }
        .header-doc .entreprise-info { font-size: 8px; color: #075985; line-height: 1.6; }
        .header-doc .document-box { background: #bae6fd; padding: 8px; border: 1px solid #7dd3fc; border-radius: 3px; display: inline-block; }
        .header-doc .document-title { font-weight: 700; font-size: 14px; margin-bottom:  3px; color: #0c4a6e; }
        .header-doc .document-info { font-size: 8px; color: #075985; }
        .header { text-align: center; margin-bottom: 6px; padding: 8px; background: #dbeafe; color: #1e3a8a; border: 1px solid #93c5fd; border-radius: 3px; }
        .header h1 { font-size: 14px; margin-bottom:  3px; }
        .header .subtitle { font-size: 8px; opacity: 0.9; }
        .section { margin-bottom: 6px; padding: 5px; border: 1px solid #e5e7eb; border-radius: 3px; background: #f9fafb; }
        .section-title { font-size: 8px; font-weight: bold; margin-bottom: 4px; padding-bottom: 5px; border-bottom: 1px solid #7dd3fc; color: #0c4a6e; }
        table { width: 100%; border-collapse: collapse; margin-top:  3px; }
        table th { background: #dbeafe; color: #1e3a8a; padding: 2px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #93c5fd; }
        table td { padding: 5px; border: 1px solid #bfdbfe; font-size: 8px; }
        table tr:nth-child(even) { background: #eff6ff; }
        .stat-box { display: inline-block; padding: 6px 10px; margin: 5px; background: #e0f2fe; border: 1px solid #7dd3fc; border-radius: 3px; }
        .stat-label { font-size: 7px; color: #075985; }
        .stat-value { font-size: 8px; font-weight: bold; color: #0c4a6e; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 7px; color: #6b7280; padding: 5px; border-top: 1px solid #e5e7eb; background: white; }
        @page { margin: 10mm 25mm 25mm 25mm; }
        .highlight { background: #fef3c7; padding: 5px; border-left: 2px solid #fcd34d; margin: 8px 0; }
        .grid-2 { display: table; width: 100%; }
        .grid-2 > div { display: table-cell; width: 50%; padding: 0 5px; vertical-align: top; }
    </style>
</head>
<body>
    @php
        $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
        $dateFormatted = \Carbon\Carbon::parse($date)->format('d/m/Y');
        $nomEntreprise = $entreprise->nom ?? $entreprise->nom_societe ?? 'Entreprise';
    @endphp

    <!-- En-tête du document -->
    <div class="header-doc">
        <table>
            <tr>
                <td style="width: 60%;">
                    <div class="entreprise-name">{{ $nomEntreprise }}</div>
                    @if($entreprise && $entreprise->activite)
                    <div style="font-size: 8px; color: #4b5563; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                        {{ $entreprise->activite }}
                    </div>
                    @endif
                    <div class="entreprise-info">
                        @if($entreprise && $entreprise->adresse)
                            <div style="margin-bottom: 4px;">📍 {{ $entreprise->adresse }}</div>
                        @endif
                        @if($entreprise && $entreprise->tel_1)
                            <div style="margin-bottom: 4px;">📞 {{ $entreprise->tel_1 }}</div>
                        @endif
                        @if($entreprise && $entreprise->email)
                            <div style="margin-bottom: 4px;">✉️ {{ $entreprise->email }}</div>
                        @endif
                    </div>
                </td>
                <td style="width: 40%; text-align: right;">
                    <div class="document-box">
                        <div class="document-title">📊 RAPPORT DE CLÔTURE</div>
                        <div class="document-info">Date : {{ $dateFormatted }}</div>
                        @if($caisseInfo && $caisseInfo['nom'] && $caisseInfo['nom'] !== 'N/A')
                            <div class="document-info">Caisse : {{ $caisseInfo['nom'] }}</div>
                            @if($caisseInfo['agence'] && $caisseInfo['agence'] !== 'N/A')
                                <div class="document-info">Agence : {{ $caisseInfo['agence'] }}</div>
                            @endif
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Statistiques générales -->
    <div class="section">
        <div class="section-title">📈 Statistiques Générales</div>
        <div class="grid-2">
            <div>
                <div class="stat-box">
                    <div class="stat-label">Encaissements</div>
                    <div class="stat-value">{{ $stats['encaissements'] ?? '0 FCFA' }}</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Décaissements</div>
                    <div class="stat-value">{{ $stats['decaissements'] ?? '0 FCFA' }}</div>
                </div>
            </div>
            <div>
                <div class="stat-box">
                    <div class="stat-label">Solde Initial</div>
                    <div class="stat-value">{{ $stats['solde_initial_journee'] ?? '0 FCFA' }}</div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Solde Final</div>
                    <div class="stat-value">{{ $stats['solde_fin_journee'] ?? '0 FCFA' }}</div>
                </div>
            </div>
        </div>
        <div class="highlight">
            <strong>Nombre total de mouvements :</strong> {{ $stats['nombre_mouvements'] ?? 0 }}
        </div>
    </div>

    <!-- Factures -->
    @if(isset($factures['vente_direct']) || isset($factures['terme']))
    <div class="section">
        <div class="section-title">📄 Factures de la Journée</div>
        
        @if(isset($factures['vente_direct']) && count($factures['vente_direct']) > 0)
        <div style="margin-bottom:  3px;">
            <strong>Vente Direct ({{ count($factures['vente_direct']) }})</strong>
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th class="text-right">HT</th>
                        <th class="text-right">TTC</th>
                        <th>Mode Paiement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($factures['vente_direct'] as $facture)
                    <tr>
                        <td>{{ $facture['code_facture'] ?? '-' }}</td>
                        <td>{{ $facture['client'] ?? '-' }}</td>
                        <td>{{ $facture['date_facture'] ?? '-' }}</td>
                        <td class="text-right">{{ number_format($facture['montant_ht'] ?? 0, 0, ',', ' ') }} FCFA</td>
                        <td class="text-right">{{ number_format($facture['montant_ttc'] ?? 0, 0, ',', ' ') }} FCFA</td>
                        <td>{{ $facture['mode_paiement'] ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @if(isset($factures['terme']) && count($factures['terme']) > 0)
        <div>
            <strong>Factures à Terme ({{ count($factures['terme']) }})</strong>
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th class="text-right">HT</th>
                        <th class="text-right">TTC</th>
                        <th>Mode Paiement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($factures['terme'] as $facture)
                    <tr>
                        <td>{{ $facture['code_facture'] ?? '-' }}</td>
                        <td>{{ $facture['client'] ?? '-' }}</td>
                        <td>{{ $facture['date_facture'] ?? '-' }}</td>
                        <td class="text-right">{{ number_format($facture['montant_ht'] ?? 0, 0, ',', ' ') }} FCFA</td>
                        <td class="text-right">{{ number_format($facture['montant_ttc'] ?? 0, 0, ',', ' ') }} FCFA</td>
                        <td>{{ $facture['mode_paiement'] ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
    @endif

    <!-- Encaissements par mode -->
    @if(isset($encaissements) && is_array($encaissements) && count($encaissements) > 0)
    <div class="section">
        <div class="section-title">💰 Encaissements par Mode de Paiement</div>
        <table>
            <thead>
                <tr>
                    <th>Mode de Paiement</th>
                    <th class="text-right">Nombre</th>
                    <th class="text-right">Montant Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($encaissements as $groupe)
                <tr>
                    <td>{{ $groupe['mode_paiement'] ?? 'Non spécifié' }}</td>
                    <td class="text-right">{{ $groupe['nombre'] ?? 0 }}</td>
                    <td class="text-right">{{ number_format($groupe['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- Décaissements par nature -->
    @if(isset($decaissements) && is_array($decaissements) && count($decaissements) > 0)
    <div class="section">
        <div class="section-title">💸 Décaissements par Nature</div>
        <table>
            <thead>
                <tr>
                    <th>Nature</th>
                    <th class="text-right">Nombre</th>
                    <th class="text-right">Montant Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($decaissements as $groupe)
                <tr>
                    <td>{{ $groupe['nature'] ?? 'Non spécifié' }}</td>
                    <td class="text-right">{{ $groupe['nombre'] ?? 0 }}</td>
                    <td class="text-right">{{ number_format($groupe['montant_total'] ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- État de synthèse -->
    @if(isset($synthese))
    <div class="section">
        <div class="section-title">📊 État de Synthèse</div>
        <div class="highlight">
            <strong>Solde Net :</strong> {{ $synthese['solde_net']['total_formatted'] ?? '0 FCFA' }}
        </div>
    </div>
    @endif

    <!-- Arrêté des caisses -->
    @if(isset($arrete) && is_array($arrete) && count($arrete) > 0)
    <div class="section">
        <div class="section-title">🏦 Arrêté des Caisses</div>
        @foreach($arrete as $caisse)
        @php
            $caisseNom = $caisse['caisse_nom'] ?? $caisse['nom_caisse'] ?? 'Caisse non identifiée';
            $agenceNom = $caisse['agence'] ?? $caisse['agence_nom'] ?? '';
        @endphp
        <div style="margin-bottom: 6px; padding: 5px; border: 1px solid #7dd3fc; border-radius: 3px; background: #e0f2fe;">
            <strong>{{ $caisseNom }}@if($agenceNom && $agenceNom !== 'N/A') ({{ $agenceNom }})@endif</strong>
            <table style="margin-top:  3px;">
                <tr>
                    <td><strong>Solde Initial :</strong></td>
                    <td class="text-right">{{ $caisse['solde_initial_formatted'] ?? '0 FCFA' }}</td>
                </tr>
                <tr>
                    <td><strong>Solde Final :</strong></td>
                    <td class="text-right">{{ $caisse['solde_final_formatted'] ?? '0 FCFA' }}</td>
                </tr>
                <tr>
                    <td><strong>Variation :</strong></td>
                    <td class="text-right">{{ $caisse['variation_formatted'] ?? '0 FCFA' }}</td>
                </tr>
                <tr>
                    <td><strong>Nombre de mouvements :</strong></td>
                    <td class="text-right">{{ $caisse['nombre_mouvements'] ?? 0 }}</td>
                </tr>
            </table>
        </div>
        @endforeach
    </div>
    @endif

    <!-- Pied de page -->
    <div class="footer">
        Rapport généré le {{ \Carbon\Carbon::parse($date_generation)->format('d/m/Y à H:i') }} | 
        {{ $entreprise->nom_societe ?? 'Entreprise' }}
    </div>
</body>
</html>

