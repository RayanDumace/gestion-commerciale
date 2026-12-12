<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de Commande - {{ $document->code_facture ?? 'BC' }}</title>
    @include('pdf.partials.styles')
    <style>
        table.table th, table.table td,
        table.items-table th, table.items-table td {
            text-align: center !important;
            vertical-align: middle !important;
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

    @include("pdf.partials.headers.{$modeleHeader}", [
        'document_title' => 'BON DE COMMANDE',
        'document_code' => $code_document ?? ($document->code_facture ?? $document->code_bon_commande),
        'document' => $document,
        'entreprise' => $entreprise
    ])

        @if($document->commentaire_impression)
            <div class="notes-box">
                {!! $document->commentaire_impression !!}
            </div>
        @endif

        <div class="info-columns">
            <div class="info-column">
                <div class="info-column-title">Client</div>
                <div class="info-list">
                    <div class="info-row">
                        <div class="info-row-key">Client</div>
                        <div class="info-row-value">{{ $document->client->nom ?? $document->client_detail ?? 'N/A' }}</div>
                    </div>
                    @if($document->acheteur)
                        <div class="info-row">
                            <div class="info-row-key">Acheteur</div>
                            <div class="info-row-value">{{ $document->acheteur }}</div>
                        </div>
                    @endif
                    @if($document->client && $document->client->telephone)
                        <div class="info-row">
                            <div class="info-row-key">Téléphone</div>
                            <div class="info-row-value">{{ $document->client->telephone }}</div>
                        </div>
                    @endif
                    @if($document->client && $document->client->adresse)
                        <div class="info-row">
                            <div class="info-row-key">Adresse</div>
                            <div class="info-row-value">{{ $document->client->adresse }}</div>
                        </div>
                    @endif
                    @if($document->client && $document->client->rcc)
                        <div class="info-row">
                            <div class="info-row-key">RCC</div>
                            <div class="info-row-value">{{ $document->client->rcc }}</div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="info-column">
                <div class="info-column-title">Informations document</div>
                <div class="info-list">
                    <div class="info-row">
                        <div class="info-row-key">Numéro</div>
                        <div class="info-row-value">{{ $document->code_facture ?? $document->code_bon_commande }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-row-key">Date</div>
                        <div class="info-row-value">{{ $document->date_facture ? $document->date_facture->format('d/m/Y') : date('d/m/Y') }}</div>
                    </div>
                    @if($document->agence)
                        <div class="info-row">
                            <div class="info-row-key">Agence</div>
                            <div class="info-row-value">{{ $document->agence->libelle ?? $document->agence->nom ?? 'N/A' }}</div>
                        </div>
                    @endif
                    @if($document->statut)
                        <div class="info-row">
                            <div class="info-row-key">Statut</div>
                            <div class="info-row-value">{{ strtoupper($document->statut) }}</div>
                        </div>
                    @endif
                    @if($document->mode_paiement ?? false)
                        <div class="info-row">
                            <div class="info-row-key">Mode de paiement</div>
                            <div class="info-row-value">{{ $document->mode_paiement }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="section-title">Articles</div>

        @php $index = 1; @endphp

        <table class="table">
            <thead>
            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th style="width: 43%;">Article</th>
                <th class="text-center" style="width: 17%;">Quantité</th>
                <th class="text-right" style="width: 17%;">Prix unitaire</th>
                <th class="text-right" style="width: 18%;">Total</th>
            </tr>
            </thead>
            <tbody>
            @forelse(($document->lignes ?? []) as $ligne)
                @php
                    $tva = (float) ($ligne->tva ?? $document->tva ?? 0);
                    $precompte = (float) ($document->precompte ?? 0);
                    $prixHT = (float) ($ligne->prix_vente_ht ?? 0);
                    $quantite = (float) ($ligne->quantite ?? 0);
                    $totalHT = (float) ($ligne->total_ligne_ht ?? ($quantite * $prixHT));
                    $ligneTTC = (float) ($ligne->montant_ttc ?? $ligne->total_ligne_ttc ?? 0);
                    if ($ligneTTC <= 0) {
                        $ligneTTC = $totalHT * (1 + (($tva + $precompte) / 100));
                    }
                    $prixUnitaireTTC = $quantite > 0 ? $ligneTTC / $quantite : 0;
                @endphp
                <tr>
                    <td class="text-center">{{ $index++ }}</td>
                    <td>
                        <strong>{{ $ligne->designation ?? $ligne->article->nom ?? 'Article' }}</strong>
                        @if($ligne->description)
                            <br><span style="font-size: 8px; color: #6b7280;">{{ $ligne->description }}</span>
                        @endif
                    </td>
                    @php
                        $prixPour = \App\Support\DocumentUnitFormatter::type($ligne);
                        $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                        $quantitePieces = ($prixPour === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                        $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                    @endphp
                    <td class="text-center">
                        <div>
                            <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                            <span style="font-size: 8px; color: #64748b;">
                                {{ $uniteAffichage }}
                            </span>
                        </div>
                        @if($quantitePieces)
                            <div style="font-size: 8px; color: #94a3b8; margin-top: 2px;">
                                {{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}
                            </div>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($prixUnitaireTTC, 0, ',', ' ') }} FCFA</td>
                    <td class="text-right">{{ number_format($ligneTTC, 0, ',', ' ') }} FCFA</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Aucun article enregistré</td>
                </tr>
            @endforelse
            </tbody>
        </table>

        @php
            $tauxRemiseGlobal = (float) ($document->remise ?? 0);
            $tauxEscompteGlobal = (float) ($document->escompte ?? 0);
            $totalTTCNet = (float) ($document->montant_ttc ?? $document->total_ttc ?? 0);
            $coefficientNet = (1 - ($tauxRemiseGlobal / 100)) * (1 + ($tauxEscompteGlobal / 100));
            $totalTTCBrut = $coefficientNet > 0 ? $totalTTCNet / $coefficientNet : $totalTTCNet;
            $montantRemiseGlobal = $totalTTCBrut * ($tauxRemiseGlobal / 100);
            $montantEscompteGlobal = ($totalTTCBrut - $montantRemiseGlobal) * ($tauxEscompteGlobal / 100);
        @endphp

        <table class="summary-table">
            <tbody>
            @if($tauxRemiseGlobal > 0 || $tauxEscompteGlobal > 0)
                <tr>
                    <td class="summary-label">Total TTC brut</td>
                    <td class="summary-value">{{ number_format($totalTTCBrut, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endif
            @if($tauxRemiseGlobal > 0)
                <tr>
                    <td class="summary-label">Remise (-{{ \App\Support\NumberDisplay::format($tauxRemiseGlobal, 2, ',', ' ') }}%)</td>
                    <td class="summary-value">-{{ number_format($montantRemiseGlobal, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endif
            @if($tauxEscompteGlobal > 0)
                <tr>
                    <td class="summary-label">Escompte (+{{ \App\Support\NumberDisplay::format($tauxEscompteGlobal, 2, ',', ' ') }}%)</td>
                    <td class="summary-value">+{{ number_format($montantEscompteGlobal, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endif
            <tr>
                <td class="summary-label">Total HT net</td>
                <td class="summary-value">{{ number_format($document->montant_ht ?? $document->total_ht ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            <tr>
                <td class="summary-label">TVA</td>
                <td class="summary-value">{{ number_format($document->montant_tva ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            <tr class="summary-total-row">
                <td class="summary-label">Total TTC</td>
                <td class="summary-value">{{ number_format($document->montant_ttc ?? $document->total_ttc ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            </tbody>
        </table>

        @if($document->commentaire)
            <div class="notes-box">
                <strong>Notes :</strong><br>
                {{ $document->commentaire }}
            </div>
        @endif

        @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
