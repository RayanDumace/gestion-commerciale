<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de Commande - {{ $bonCommande->code_bon_commande }}</title>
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

    <div class="document-wrapper">
        @php
            // Créer un objet document temporaire pour le header
            $document = (object) [
                'date_bon_commande' => $bonCommande->date_bon_commande,
                'code_bon_commande' => $bonCommande->code_bon_commande,
                'statut' => $bonCommande->statut ?? null
            ];
        @endphp
        @include("pdf.partials.headers.{$modeleHeader}", [
            'document_title' => 'BON DE COMMANDE', 
            'document_code' => $code_document ?? $bonCommande->code_bon_commande, 
            'entreprise' => $entreprise,
            'document' => $document
        ])

        @if($bonCommande->commentaire_impression)
            <div class="notes-box">
                {!! $bonCommande->commentaire_impression !!}
            </div>
        @endif

        <div class="info-columns">
            <div class="info-column">
                <div class="info-column-title">Client</div>
                <div class="info-list">
                    <div class="info-row">
                        <div class="info-row-key">Client</div>
                        <div class="info-row-value">{{ $bonCommande->acheteur ?? (($bonCommande->client && $bonCommande->client->nom) ? $bonCommande->client->nom : 'N/A') }}</div>
                    </div>
                    @if($bonCommande->client && $bonCommande->client->adresse)
                        <div class="info-row">
                            <div class="info-row-key">Adresse</div>
                            <div class="info-row-value">{{ $bonCommande->client->adresse }}</div>
                        </div>
                    @endif
                    @if($bonCommande->client && $bonCommande->client->telephone)
                        <div class="info-row">
                            <div class="info-row-key">Téléphone</div>
                            <div class="info-row-value">{{ $bonCommande->client->telephone }}</div>
                        </div>
                    @endif
                    @if($bonCommande->client && $bonCommande->client->email)
                        <div class="info-row">
                            <div class="info-row-key">Email</div>
                            <div class="info-row-value">{{ $bonCommande->client->email }}</div>
                        </div>
                    @endif
                    @if($bonCommande->client && $bonCommande->client->rcc)
                        <div class="info-row">
                            <div class="info-row-key">RCC</div>
                            <div class="info-row-value">{{ $bonCommande->client->rcc }}</div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="info-column">
                <div class="info-column-title">Informations document</div>
                <div class="info-list">
                    <div class="info-row">
                        <div class="info-row-key">Numéro</div>
                        <div class="info-row-value">{{ $bonCommande->code_bon_commande }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-row-key">Date</div>
                        <div class="info-row-value">{{ $bonCommande->date_bon_commande ? (is_string($bonCommande->date_bon_commande) ? $bonCommande->date_bon_commande : $bonCommande->date_bon_commande->format('d/m/Y')) : 'N/A' }}</div>
                    </div>
                    @if($bonCommande->agence)
                        <div class="info-row">
                            <div class="info-row-key">Agence</div>
                            <div class="info-row-value">{{ $bonCommande->agence->libelle ?? 'N/A' }}</div>
                        </div>
                    @endif
                    @if($bonCommande->mode_paiement || ($bonCommande->modePaiement && $bonCommande->modePaiement->libelle))
                        <div class="info-row">
                            <div class="info-row-key">Mode de paiement</div>
                            <div class="info-row-value">{{ $bonCommande->mode_paiement ?? ($bonCommande->modePaiement ? $bonCommande->modePaiement->libelle : 'N/A') }}</div>
                        </div>
                    @endif
                    @if($bonCommande->statut)
                        <div class="info-row">
                            <div class="info-row-key">Statut</div>
                            <div class="info-row-value">{{ strtoupper($bonCommande->statut) }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @php
            $afficherTVA = ($bonCommande->tva ?? 0) > 0;
            $afficherPrecompte = ($bonCommande->precompte ?? 0) > 0;
        @endphp

        <div class="section-title">Articles commandés</div>

        <table class="table">
            <thead>
            <tr>
                <th style="width: {{ $afficherTVA || $afficherPrecompte ? '32%' : '40%' }};">Article</th>
                <th class="text-center" style="width: 15%;">Quantité</th>
                <th class="text-right" style="width: {{ $afficherTVA || $afficherPrecompte ? '15%' : '20%' }};">Prix HT</th>
                @if($afficherTVA)
                    <th class="text-right" style="width: 10%;">TVA %</th>
                @endif
                @if($afficherPrecompte)
                    <th class="text-right" style="width: 10%;">Précompte %</th>
                @endif
                <th class="text-right" style="width: {{ $afficherTVA || $afficherPrecompte ? '18%' : '25%' }};">Total TTC</th>
            </tr>
            </thead>
            <tbody>
            @forelse(($bonCommande->lignes ?? []) as $ligne)
                @php
                    $quantite = $ligne->quantite ?? 0;
                    $prixHT = $ligne->prix_vente_ht ?? 0;
                    $tauxTVA = $bonCommande->tva ?? 0;
                    $tauxPrecompte = $bonCommande->precompte ?? 0;
                    $totalHT = $quantite * $prixHT;
                    $totalTTC = $totalHT * (1 + (($tauxTVA + $tauxPrecompte) / 100));
                @endphp
                <tr>
                    <td>
                        <strong>{{ $ligne->article->nom ?? $ligne->article_nom ?? 'Article' }}</strong>
                        @if($ligne->article && $ligne->article->code)
                            <br><span style="font-size: 8px; color: #6b7280; font-family: 'Courier New', monospace;">{{ $ligne->article->code }}</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @php
                            $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
                            $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                            $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                        @endphp
                        {{ \App\Support\DocumentUnitFormatter::formaterNombre((float) ($quantite)) }} {{ $uniteAffichage }}
                        @if($typeUnite === 'pack' && $multiplicateur > 1)
                            <br><span style="font-size: 8px; color: #6b7280;">{{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}</span>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($prixHT, 0, ',', ' ') }} FCFA</td>
                    @if($afficherTVA)
                        <td class="text-right">{{ \App\Support\NumberDisplay::format($tauxTVA, 2, ',', ' ') }}%</td>
                    @endif
                    @if($afficherPrecompte)
                        <td class="text-right">{{ \App\Support\NumberDisplay::format($tauxPrecompte, 2, ',', ' ') }}%</td>
                    @endif
                    <td class="text-right">{{ number_format($totalTTC, 0, ',', ' ') }} FCFA</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 4 + ($afficherTVA ? 1 : 0) + ($afficherPrecompte ? 1 : 0) }}" class="text-center">
                        Aucun article enregistré
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>

        @php
            $tauxRemiseGlobal = (float) ($bonCommande->remise ?? 0);
            $tauxEscompteGlobal = (float) ($bonCommande->escompte ?? 0);
            $totalTTCNet = (float) ($bonCommande->total_ttc ?? $bonCommande->montant_ttc ?? 0);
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
                <td class="summary-value">{{ number_format($bonCommande->total_ht ?? $bonCommande->montant_ht ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            <tr>
                <td class="summary-label">TVA</td>
                <td class="summary-value">{{ number_format($bonCommande->montant_tva ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            @if(($bonCommande->montant_precompte ?? 0) > 0)
                <tr>
                    <td class="summary-label">Précompte</td>
                    <td class="summary-value">{{ number_format($bonCommande->montant_precompte ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endif
            <tr class="summary-total-row">
                <td class="summary-label">Total TTC</td>
                <td class="summary-value">{{ number_format($bonCommande->total_ttc ?? $bonCommande->montant_ttc ?? 0, 0, ',', ' ') }} FCFA</td>
            </tr>
            </tbody>
        </table>

        @if($bonCommande->commentaire)
            <div class="notes-box">
                <strong>Commentaire :</strong><br>
                {{ $bonCommande->commentaire }}
            </div>
        @endif


        @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
    </div>
</body>
</html>
