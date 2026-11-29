<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture - {{ $facture->code_facture }}</title>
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
        'document_title' => 'FACTURE',
        'document_code' => $code_document ?? $facture->code_facture
    , 'entreprise' => $entreprise])

        @if($facture->commentaire_impression)
            <div class="notes-box">
                {!! $facture->commentaire_impression !!}
            </div>
        @endif

        <div class="info-columns">
            <div class="info-column">
                <div class="info-column-title">Client</div>
                <div class="info-list">
                    <div class="info-row">
                        <div class="info-row-key">Client</div>
                        <div class="info-row-value">{{ $facture->client->nom ?? $facture->acheteur ?? 'N/A' }}</div>
                    </div>
                    @if($facture->client && ($facture->client->nui || $facture->client->num_contribuable))
                        <div class="info-row">
                            <div class="info-row-key">NUI</div>
                            <div class="info-row-value">{{ $facture->client->nui ?? $facture->client->num_contribuable }}</div>
                        </div>
                    @endif
                    @if($facture->client && $facture->client->rcc)
                        <div class="info-row">
                            <div class="info-row-key">RCC</div>
                            <div class="info-row-value">{{ $facture->client->rcc }}</div>
                        </div>
                    @endif
                    @if($facture->client && $facture->client->adresse)
                        <div class="info-row">
                            <div class="info-row-key">Adresse</div>
                            <div class="info-row-value">{{ $facture->client->adresse }}</div>
                        </div>
                    @endif
                    @if($facture->client && $facture->client->telephone)
                        <div class="info-row">
                            <div class="info-row-key">Téléphone</div>
                            <div class="info-row-value">{{ $facture->client->telephone }}</div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="info-column">
                <div class="info-column-title">Informations facture</div>
                <div class="info-list">
                    <div class="info-row">
                        <div class="info-row-key">Numéro</div>
                        <div class="info-row-value">{{ $facture->code_facture }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-row-key">Date</div>
                        <div class="info-row-value">{{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : 'N/A' }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-row-key">Échéance</div>
                        <div class="info-row-value">{{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : 'N/A' }}</div>
                    </div>
                    @if($facture->vendeur)
                        <div class="info-row">
                            <div class="info-row-key">Vendeur</div>
                            <div class="info-row-value">{{ $facture->vendeur }}</div>
                        </div>
                    @endif
                    @if($facture->agence)
                        <div class="info-row">
                            <div class="info-row-key">Agence</div>
                            <div class="info-row-value">{{ $facture->agence->libelle ?? 'N/A' }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="section-title">Détail des articles</div>

        @php $index = 1; @endphp

        <table class="table">
            <thead>
            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th style="width: 35%;">Article</th>
                <th class="text-center" style="width: 10%;">Quantité</th>
                <th class="text-center" style="width: 10%;">Unité</th>
                <th class="text-right" style="width: 15%;">Prix HT</th>
                <th class="text-right" style="width: 10%;">TVA %</th>
                <th class="text-right" style="width: 15%;">Total TTC</th>
            </tr>
            </thead>
            <tbody>
            @foreach($facture->lignes as $ligne)
                @php
                    $quantite = $ligne->quantite ?? 0;
                    $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
                    $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                    $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                    $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                @endphp
                <tr>
                    <td class="text-center">{{ $index++ }}</td>
                    <td>
                        <strong>{{ $ligne->nom ?? $ligne->article->nom ?? 'Article' }}</strong>
                        @if($ligne->description)
                            <br><span style="font-size: 8px; color: #6b7280;">{{ $ligne->description }}</span>
                        @endif
                    </td>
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
                    <td class="text-center">{{ $uniteAffichage }}</td>
                    <td class="text-right">{{ number_format($ligne->prix_vente_ht, 0, ',', ' ') }} FCFA</td>
                    <td class="text-right">{{ \App\Support\NumberDisplay::format($ligne->taux_tva, 2, ',', ' ') }}%</td>
                    <td class="text-right">{{ number_format($ligne->total_ligne_ttc, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <table class="summary-table">
            <tbody>
            <tr>
                <td class="summary-label">Montant HT</td>
                <td class="summary-value">{{ number_format($facture->montant_ht ?? $facture->total_ht, 0, ',', ' ') }} FCFA</td>
            </tr>
            <tr>
                <td class="summary-label">TVA</td>
                <td class="summary-value">{{ \App\Support\NumberDisplay::format($facture->montant_tva ?? 0, 2, ',', ' ') }} FCFA</td>
            </tr>
            @if(($facture->remise > 0))
                <tr>
                    <td class="summary-label">Remise</td>
                    <td class="summary-value">- {{ number_format($facture->remise, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endif
            @if(($facture->montant_precompte ?? 0) > 0)
                <tr>
                    <td class="summary-label">Précompte</td>
                    <td class="summary-value">{{ number_format($facture->montant_precompte, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endif
            @if(($facture->acompte ?? 0) > 0)
                <tr>
                    <td class="summary-label">Acompte</td>
                    <td class="summary-value">- {{ number_format($facture->acompte, 0, ',', ' ') }} FCFA</td>
                </tr>
            @endif
            <tr class="summary-total-row">
                <td class="summary-label">Montant TTC</td>
                <td class="summary-value">{{ number_format($facture->montant_ttc ?? $facture->total_ttc, 0, ',', ' ') }} FCFA</td>
            </tr>
            </tbody>
        </table>

        @if($facture->commentaire)
            <div class="notes-box">
                <strong>Observations :</strong><br>
                {{ $facture->commentaire }}
            </div>
        @endif

        @include("pdf.partials.footers.{$modeleFooter}", [
            'document_code' => $code_document ?? $facture->code_facture
        ])
</body>
</html>

