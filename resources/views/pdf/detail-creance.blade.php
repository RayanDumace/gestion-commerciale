<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail Créance - {{ $facture->code_facture }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header-title { text-align: center; margin: 15px 0; padding: 5px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1px solid #2563eb; border-radius: 3px; }
        .header-title h1 { font-size: 14px; color: #1e40af; margin-bottom:  3px; }
        .header-title .date { font-size: 8px; color: #6b7280; }
        .section { margin-bottom: 12px; padding: 5px; border: 1px solid #e5e7eb; border-radius: 3px; background: #f9fafb; }
        .section-title { font-size: 8px; font-weight: bold; color: #2563eb; margin-bottom: 4px; padding-bottom: 5px; border-bottom: 2px solid #2563eb; }
        .info-row { display: table; width: 100%; margin: 4px 0; }
        .info-label { display: table-cell; font-size: 8px; font-weight: bold; color: #6b7280; width: 40%; }
        .info-value { display: table-cell; font-size: 8px; color: #1f2937; font-weight: bold; }
        .grid-2 { display: table; width: 100%; }
        .col-50 { display: table-cell; width: 50%; padding: 0 5px; }
        .montant-box { padding: 5px; margin: 5px 0; border-radius: 3px; text-align: center; }
        .montant-box.initial { background: #dbeafe; border: 1px solid #3b82f6; }
        .montant-box.paye { background: #d1fae5; border: 1px solid #10b981; }
        .montant-box.restant { background: #fee2e2; border: 1px solid #ef4444; }
        .montant-label { font-size: 8px; color: #6b7280; margin-bottom: 3px; }
        .montant-value { font-size: 14px; font-weight: bold; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: 8px; font-weight: bold; }
        .badge-venir { background: #d1fae5; color: #065f46; }
        .badge-retard { background: #fee2e2; color: #991b1b; }
        .badge-solde { background: #dbeafe; color: #1e40af; }
        table { width: 100%; border-collapse: collapse; margin-top:  3px; }
        thead { background: #3b82f6; color: white; }
        th { padding: 2px 1px; text-align: left; font-size: 8px; border: 1px solid #000; }
        tbody tr { border-bottom: 1px solid #e5e7eb; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        td { padding: 5px 4px; font-size: 8px; border: 1px solid #ddd; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 7px; color: #6b7280; padding: 5px; border-top: 1px solid #e5e7eb; }
        @page { margin: 10mm 25mm 20mm 25mm; }
        .progress-bar { width: 100%; height: 15px; background: #e5e7eb; border-radius: 8px; overflow: hidden; margin: 5px 0; }
        .progress-fill { height: 100%; background: linear-gradient(90deg, #10b981, #059669); }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'DÉTAIL CRÉANCE', 'document_code' => (isset($suiviCreance) && $suiviCreance && $suiviCreance->reference) ? $suiviCreance->reference : $facture->code_facture])

    <div class="header-title">
        <h1>📋 DÉTAIL COMPLET DE LA CRÉANCE</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <!-- Informations de base -->
    <div class="section">
        <div class="section-title">🏢 INFORMATIONS DE BASE</div>
        <div class="grid-2">
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Client :</div>
                    <div class="info-value">{{ $facture->client ? $facture->client->nom : $facture->acheteur }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Code client :</div>
                    <div class="info-value">{{ $facture->client ? $facture->client->code : 'N/A' }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">N° Facture :</div>
                    <div class="info-value" style="color: #2563eb;">{{ $facture->code_facture }}</div>
                </div>
                @if(isset($suiviCreance) && $suiviCreance && $suiviCreance->reference)
                <div class="info-row">
                    <div class="info-label">Réf. suivi créance :</div>
                    <div class="info-value" style="font-family: monospace; color: #2563eb;">{{ $suiviCreance->reference }}</div>
                </div>
                @endif
            </div>
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Date facture :</div>
                    <div class="info-value">{{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : 'N/A' }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date échéance :</div>
                    <div class="info-value">{{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : 'N/A' }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Délai accordé :</div>
                    <div class="info-value">{{ $facture->client ? $facture->client->delai_echeance : 'N/A' }} jours</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Montants -->
    <div class="section">
        <div class="section-title">💰 MONTANTS</div>
        <div class="grid-2">
            <div class="col-50">
                <div class="montant-box initial">
                    <div class="montant-label">Montant Initial TTC</div>
                    <div class="montant-value" style="color: #2563eb;">{{ number_format($facture->total_ttc, 0, ',', ' ') }} FCFA</div>
                </div>
            </div>
            <div class="col-50">
                <div class="montant-box paye">
                    <div class="montant-label">Total Payé</div>
                    <div class="montant-value" style="color: #059669;">{{ number_format($total_paye, 0, ',', ' ') }} FCFA</div>
                </div>
            </div>
        </div>
        <div class="montant-box restant">
            <div class="montant-label">Reste à Payer</div>
            <div class="montant-value" style="color: #dc2626; font-size: 16px;">{{ number_format($reste_a_payer, 0, ',', ' ') }} FCFA</div>
        </div>
        
        <!-- Barre de progression -->
        <div style="margin-top:  3px;">
            <div class="info-row">
                <div class="info-label">Progression du paiement :</div>
                <div class="info-value">{{ $facture->total_ttc > 0 ? round(($total_paye / $facture->total_ttc) * 100, 2) : 0 }}%</div>
            </div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: {{ $facture->total_ttc > 0 ? ($total_paye / $facture->total_ttc) * 100 : 0 }}%;"></div>
            </div>
        </div>
    </div>

    <!-- Délais et échéances -->
    <div class="section">
        <div class="section-title">⏰ DÉLAIS ET ÉCHÉANCES</div>
        <div class="grid-2">
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Statut :</div>
                    <div class="info-value">
                        @if($reste_a_payer <= 0)
                            <span class="badge badge-solde">Soldée</span>
                        @elseif($jours_retard > 0)
                            <span class="badge badge-retard">En retard</span>
                        @else
                            <span class="badge badge-venir">À venir</span>
                        @endif
                    </div>
                </div>
                @if($jours_retard > 0)
                <div class="info-row">
                    <div class="info-label">Jours de retard :</div>
                    <div class="info-value" style="color: #dc2626;">{{ $jours_retard }} jours</div>
                </div>
                @else
                <div class="info-row">
                    <div class="info-label">Jours restants :</div>
                    <div class="info-value" style="color: #059669;">{{ $jours_restants }} jours</div>
                </div>
                @endif
            </div>
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Dernier paiement :</div>
                    <div class="info-value">
                        {{ $facture->date_dernier_versement ? \Carbon\Carbon::parse($facture->date_dernier_versement)->format('d/m/Y') : 'Aucun' }}
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Montant dernier paiement :</div>
                    <div class="info-value">{{ number_format($facture->dernier_versement ?? 0, 0, ',', ' ') }} FCFA</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Commercial et Vendeur -->
    <div class="section">
        <div class="section-title">👥 COMMERCIAL & VENDEUR</div>
        <div class="grid-2">
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Commercial :</div>
                    <div class="info-value">
                        {{ $facture->commercial ? ($facture->commercial->nom . ' ' . $facture->commercial->prenom) : 'Aucun commercial assigné' }}
                    </div>
                </div>
            </div>
                         <div class="col-50">
                 <div class="info-row">
                     <div class="info-label">Vendeur :</div>
                     <div class="info-value">
                         @if($facture->vendeur)
                             {{ is_string($facture->vendeur) ? $facture->vendeur : ($facture->vendeur->nom . ' ' . $facture->vendeur->prenom) }}
                         @else
                             Aucun vendeur assigné
                         @endif
                     </div>
                 </div>
             </div>
        </div>
    </div>

    <!-- Historique des paiements -->
    @if($historique && $historique->count() > 0)
    <div class="section">
        <div class="section-title">💳 HISTORIQUE DES PAIEMENTS ({{ $historique->count() }})</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 15%;">Date</th>
                    <th style="width: 15%;">Type</th>
                    <th style="width: 20%;" class="text-right">Montant</th>
                    <th style="width: 15%;">Mode</th>
                    <th style="width: 20%;" class="text-right">Reste après</th>
                    <th style="width: 15%;">Référence</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historique as $paiement)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($paiement['date'])->format('d/m/Y') }}</td>
                    <td>
                        <span class="badge {{ $paiement['type'] === 'acompte' ? 'badge-venir' : ($paiement['type'] === 'encaissement_caisse' ? 'badge-venir' : 'badge-solde') }}">
                            {{ $paiement['type'] === 'acompte' ? 'Acompte' : ($paiement['type'] === 'encaissement_caisse' ? 'Encaissement caisse' : 'Paiement') }}
                        </span>
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #059669;">{{ number_format($paiement['montant'], 0, ',', ' ') }} FCFA</td>
                    <td>{{ $paiement['mode_paiement'] }}</td>
                    <td class="text-right" style="font-weight: bold; color: #dc2626;">{{ number_format($paiement['reste_apres'], 0, ',', ' ') }} FCFA</td>
                    <td style="font-family: monospace;">{{ $paiement['reference'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <!-- Résumé des paiements -->
        <div style="margin-top:  3px; padding: 5px; background: #dbeafe; border-radius: 3px;">
            <div class="grid-2">
                <div class="col-50">
                    <div class="info-row">
                        <div class="info-label">Total payé :</div>
                        <div class="info-value" style="color: #059669; font-size: 8px;">{{ number_format($total_paye, 0, ',', ' ') }} FCFA</div>
                    </div>
                </div>
                <div class="col-50">
                    <div class="info-row">
                        <div class="info-label">Reste à payer :</div>
                        <div class="info-value" style="color: #dc2626; font-size: 8px;">{{ number_format($reste_a_payer, 0, ',', ' ') }} FCFA</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
    <div class="section" style="text-align: center; padding: 20px;">
        <svg style="width: 50px; height: 50px; margin: 0 auto; color: #9ca3af;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
        </svg>
        <p style="margin-top:  3px; font-size: 8px; color: #6b7280; font-weight: bold;">Aucun paiement enregistré</p>
        <p style="margin-top:  3px; font-size: 8px; color: #9ca3af;">Cette facture n'a pas encore reçu de paiement.</p>
    </div>
    @endif

    <!-- Résumé final -->
    <div style="margin-top: 6px; padding: 12px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 1px solid #f59e0b; border-radius: 3px;">
        <div style="text-align: center;">
            <div style="font-size: 8px; color: #92400e; margin-bottom: 4px; font-weight: bold;">💡 RÉSUMÉ DE LA CRÉANCE</div>
            <div class="grid-2">
                <div class="col-50" style="text-align: center;">
                    <div style="font-size: 8px; color: #78350f;">Montant Initial</div>
                    <div style="font-size: 8px; font-weight: bold; color: #92400e;">{{ number_format($facture->total_ttc, 0, ',', ' ') }} FCFA</div>
                </div>
                <div class="col-50" style="text-align: center;">
                    <div style="font-size: 8px; color: #78350f;">Total Payé ({{ $facture->total_ttc > 0 ? round(($total_paye / $facture->total_ttc) * 100) : 0 }}%)</div>
                    <div style="font-size: 8px; font-weight: bold; color: #059669;">{{ number_format($total_paye, 0, ',', ' ') }} FCFA</div>
                </div>
            </div>
            <div style="margin-top:  3px; padding-top: 4px; border-top: 1px solid #f59e0b;">
                <div style="font-size: 8px; color: #78350f;">Reste à Payer</div>
                <div style="font-size: 16px; font-weight: bold; color: #dc2626;">{{ number_format($reste_a_payer, 0, ',', ' ') }} FCFA</div>
            </div>
        </div>
    </div>

    @if($facture->commentaire)
    <div style="margin-top:  3px; padding: 5px; background: #f9fafb; border-left: 3px solid #2563eb; border-radius: 3px;">
        <div style="font-size: 8px; font-weight: bold; color: #2563eb; margin-bottom: 4px;">📝 Observations</div>
        <div style="font-size: 8px; color: #4b5563;">{{ $facture->commentaire }}</div>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

