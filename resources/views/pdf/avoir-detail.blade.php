<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Avoir {{ $avoir->code_avoir }}</title>
    @include('pdf.partials.styles')
    <style>
        h4 { margin: 8px 0 6px; color: #dc2626; font-size: 8px; font-weight: bold; }
        .avoir-info-box {
            margin: 6px 0;
            padding: 5px 8px;
            background: #fee2e2;
            border-left: 2px solid #dc2626;
            font-size: 8px;
            line-height: 1.2;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .client-info-box {
            margin: 6px 0;
            padding: 5px 8px;
            background: #f9fafb;
            border-left: 2px solid #6b7280;
            font-size: 8px;
            line-height: 1.2;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .motif-info-box {
            margin: 6px 0;
            padding: 5px 8px;
            background: #fffbeb;
            border-left: 2px solid #f59e0b;
            font-size: 8px;
            line-height: 1.2;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .note-box {
            margin: 6px 0;
            padding: 4px 6px;
            background: #fee2e2;
            border: 1px dashed #dc2626;
            font-size: 8px;
            color: #991b1b;
            text-align: center;
            word-wrap: break-word;
        }
        .table-avoir {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #d1d5db;
            margin-top: 4px;
            table-layout: fixed;
        }
        .table-avoir thead {
            background-color: #dc2626;
            color: white;
        }
        .table-avoir thead th {
            padding: 4px 3px;
            border: 1px solid #000;
            font-size: 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            word-wrap: break-word;
        }
        .table-avoir tbody tr {
            background-color: white;
        }
        .table-avoir tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .table-avoir tbody td {
            padding: 4px 3px;
            border: 1px solid #d1d5db;
            font-size: 8px;
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: top;
        }
        .table-avoir tbody td strong {
            font-size: 8px;
            display: block;
            word-wrap: break-word;
        }
        .totaux-table {
            margin-top: 12px;
            width: 45%;
            margin-left: auto;
            border: 1px solid #d1d5db;
            border-collapse: collapse;
        }
        .totaux-row {
            display: table;
            width: 100%;
            margin: 0;
        }
        .totaux-label {
            display: table-cell;
            font-size: 8px;
            font-weight: 600;
            color: #4b5563;
            text-align: right;
            padding: 5px;
            padding-right: 8px;
            width: 65%;
            border-bottom: 1px solid #e5e7eb;
            word-wrap: break-word;
        }
        .totaux-value {
            display: table-cell;
            font-size: 8px;
            font-weight: 600;
            color: #111827;
            text-align: right;
            padding: 5px;
            width: 35%;
            border-bottom: 1px solid #e5e7eb;
            word-wrap: break-word;
        }
        .totaux-row:last-child .totaux-label,
        .totaux-row:last-child .totaux-value {
            border-bottom: none;
        }
        .total-final {
            background-color: #dc2626;
            color: #ffffff;
        }
        .total-final .totaux-label,
        .total-final .totaux-value {
            color: #ffffff;
            font-size: 8px;
            font-weight: 700;
            padding-top: 6px;
            padding-bottom: 6px;
        }
        .observations-box {
            margin-top: 12px;
            padding: 6px 8px;
            background: #f3f4f6;
            border-left: 2px solid #9ca3af;
            font-size: 8px;
            line-height: 1.2;
            word-wrap: break-word;
        }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'AVOIR', 'document_code' => $avoir->code_avoir, 'document' => $avoir, 'entreprise' => $entreprise])

        <div style="margin-left: 0; margin-right: 0; margin-top: 20px;">
        <div class="avoir-info-box">
            <div style="margin-bottom: 4px;"><strong style="color: #991b1b;">AVOIR N°:</strong> {{ $avoir->code_avoir }}</div>
            <div style="margin-bottom: 4px;"><strong style="color: #991b1b;">Statut:</strong> <span style="font-weight: bold; color: #dc2626;">{{ strtoupper($avoir->statut ?? 'EN ATTENTE') }}</span></div>
            <div style="margin-bottom: 4px;"><strong style="color: #991b1b;">Date:</strong> {{ $avoir->date_avoir ? (is_string($avoir->date_avoir) ? \Carbon\Carbon::parse($avoir->date_avoir)->format('d/m/Y') : $avoir->date_avoir->format('d/m/Y')) : 'N/A' }}</div>
            @if($avoir->facture_reference)
            <div><strong style="color: #991b1b;">Facture Réf:</strong> {{ $avoir->facture_reference }}</div>
            @endif
        </div>

        @if($avoir->commentaire_impression)
        <div class="notes-box">
            <div style="font-size: 14px; font-weight: bold; color: #1e40af; margin-bottom: 6px;">
                NOTES :
            </div>
            <div style="font-size: 8px; color: #1f2937; line-height:  1.2;">
                {!! $avoir->commentaire_impression !!}
            </div>
        </div>
        @endif

        <div class="client-info-box">
            <strong style="color: #374151;">Client:</strong> {{ Str::limit($avoir->client->nom ?? 'Client inconnu', 50) }}
            @if($avoir->client && $avoir->client->adresse)
            <br><strong style="color: #374151;">Adresse:</strong> {{ Str::limit($avoir->client->adresse, 60) }}
            @endif
            @if($avoir->client && $avoir->client->telephone)
            <br><strong style="color: #374151;">Tél:</strong> {{ $avoir->client->telephone }}
            @endif
        </div>

        @if($avoir->motif)
        <div class="motif-info-box">
            <strong style="color: #d97706;">Motif:</strong> {{ $avoir->motif }}
            @if($avoir->motif_specifique)
            <br><strong style="color: #d97706;">Détails:</strong> {{ $avoir->motif_specifique }}
            @endif
        </div>
        @endif

        <div class="note-box">
            <strong>Note de crédit</strong> - Document de remboursement ou d'annulation partielle/totale
        </div>

        <h4>DÉTAIL DE L'AVOIR</h4>
        <table class="table-avoir">
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 40%;">Article</th>
                    <th class="text-center" style="width: 18%;">QTÉ</th>
                    <th class="text-right" style="width: 18%;">Prix HT</th>
                    <th class="text-right" style="width: 20%;">Total TTC</th>
                </tr>
            </thead>
            <tbody>
                @php $index = 1; @endphp
                @forelse(($avoir->lignes ?? []) as $ligne)
                <tr>
                    <td class="text-center">{{ $index++ }}</td>
                    <td style="word-break: break-word;">
                        <strong style="font-size: 8px;">{{ Str::limit($ligne->article->nom ?? $ligne->article_id ?? 'Article', 40) }}</strong>
                        @if($ligne->article && $ligne->article->code)
                        <br><span style="color: #6b7280; font-size: 8px;">Code: {{ $ligne->article->code }}</span>
                        @endif
                    </td>
                    @php
                        $quantite = $ligne->quantite_avoir ?? $ligne->quantite ?? 0;
                        $typeSaisieRetour = $ligne->type_saisie_retour ?? 'piece';
                        $multiplicateurRetour = floatval($ligne->multiplicateur_retour ?? 1);
                        
                        // Déterminer l'unité d'affichage selon le type de retour
                        $unite = ($typeSaisieRetour === 'pack') ? 'pack' : 'pièce';
                        $unitePluriel = ($typeSaisieRetour === 'pack') ? 'packs' : 'pièces';
                        
                        // Si c'est un pack, afficher aussi la conversion en pièces
                        $quantitePieces = null;
                        if ($typeSaisieRetour === 'pack' && $multiplicateurRetour > 1) {
                            $quantitePieces = $quantite * $multiplicateurRetour;
                        }
                        
                        // Calculer le prix unitaire à afficher selon le type
                        // Récupérer les informations de la facture pour déterminer le prix_pour
                        $prixUnitaire = $ligne->prix_unitaire ?? 0;
                        $prixPourFacture = 'pack'; // Par défaut
                        $multiplicateurFacture = $multiplicateurRetour;
                        
                        if ($avoir->facture && $avoir->facture->lignes) {
                            $ligneFacture = $avoir->facture->lignes->firstWhere('article_id', $ligne->article_id);
                            if ($ligneFacture) {
                                $prixPourFacture = $ligneFacture->prix_pour ?? 'pack';
                                $multiplicateurFacture = floatval($ligneFacture->multiplicateur ?? 24);
                                // Si le prix stocké dans la ligne d'avoir n'est pas correct, utiliser celui de la facture
                                if ($typeSaisieRetour === 'piece' && $prixPourFacture === 'pack') {
                                    // Le prix stocké est probablement par pack, mais on veut le prix par pièce
                                    $prixUnitaire = ($ligne->prix_unitaire ?? $ligneFacture->prix_vente_ht ?? 0) / $multiplicateurFacture;
                                } elseif ($typeSaisieRetour === 'pack' && $prixPourFacture === 'piece') {
                                    // Le prix stocké est probablement par pièce, mais on veut le prix par pack
                                    $prixUnitaire = ($ligne->prix_unitaire ?? $ligneFacture->prix_vente_ht ?? 0) * $multiplicateurFacture;
                                } else {
                                    // Utiliser le prix de la facture si disponible
                                    $prixUnitaire = $ligne->prix_unitaire ?? $ligneFacture->prix_vente_ht ?? 0;
                                }
                            }
                        }
                    @endphp
                    <td class="text-center">
                        <div>
                            <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                            <span style="font-size: 8px; color: #64748b;">
                                {{ $quantite > 1 ? $unitePluriel : $unite }}
                            </span>
                        </div>
                        @if($quantitePieces)
                            <div style="font-size: 8px; color: #94a3b8; margin-top: 2px;">
                                ({{ number_format($quantitePieces, 0, ',', ' ') }} pièces)
                            </div>
                        @endif
                    </td>
                    <td class="text-right">
                        {{ number_format($prixUnitaire, 0, ',', ' ') }} FCFA{{ $typeSaisieRetour === 'pack' ? '/pack' : '/pièce' }}
                    </td>
                    <td class="text-right" style="font-weight: bold;">
                        @php
                            // Utiliser le montant TTC de la ligne si disponible, sinon calculer
                            $montantHT = $ligne->montant_ht ?? ($quantite * $prixUnitaire);
                            $montantTVA = $ligne->montant_tva ?? 0;
                            $montantPrecompte = $ligne->montant_precompte ?? 0;
                            $totalTTC = $ligne->montant_ttc ?? ($montantHT + $montantTVA + $montantPrecompte);
                        @endphp
                        {{ number_format($totalTTC, 0, ',', ' ') }} FCFA
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 15px; color: #6b7280;">Aucun article</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Totaux -->
        <table class="totaux-table">
            <tbody>
                <tr class="totaux-row">
                    <td class="totaux-label">Montant HT:</td>
                    <td class="totaux-value">{{ number_format($avoir->montant_ht ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @if(($avoir->montant_tva ?? 0) > 0)
                <tr class="totaux-row">
                    <td class="totaux-label">TVA:</td>
                    <td class="totaux-value">+{{ number_format($avoir->montant_tva ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endif
                @if(($avoir->montant_precompte ?? 0) > 0)
                <tr class="totaux-row">
                    <td class="totaux-label">Précompte:</td>
                    <td class="totaux-value">-{{ number_format($avoir->montant_precompte ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endif
                <tr class="totaux-row total-final">
                    <td class="totaux-label">MONTANT TTC:</td>
                    <td class="totaux-value">{{ number_format($avoir->montant_ttc ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
            </tbody>
        </table>

        @if($avoir->observations)
        <div class="observations-box">
            <strong>Observations:</strong> {{ $avoir->observations }}
        </div>
        @endif
        </div>

        @include('pdf.partials.sales-filled-fields', ['document' => $avoir])

        @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

