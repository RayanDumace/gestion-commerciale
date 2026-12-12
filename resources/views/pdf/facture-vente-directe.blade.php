<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>FACTURE - {{ $document->code_facture ?? 'F' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #1a1a1a;
            line-height:  1.2;
            background: #ffffff;
        }
        .container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 10mm 15mm;
        }
        .header {
            display: table;
            width: 100%;
            margin-bottom: 6px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 12px;
        }
        .header-left {
            display: table-cell;
            width: 60%;
            vertical-align: top;
        }
        .header-right {
            display: table-cell;
            width: 40%;
            vertical-align: top;
            text-align: right;
        }
        .logo {
            margin-bottom:  3px;
        }
        .logo img {
            max-height: 80px;
            max-width: 200px;
        }
        .company-name {
            font-size: 24px;
            font-weight: 900;
            color: #1e293b;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .company-info {
            font-size: 8px;
            color: #475569;
            line-height: 1.6;
        }
        .invoice-title {
            font-size: 36px;
            font-weight: 900;
            color: #2563eb;
            margin-bottom:  3px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .invoice-meta {
            font-size: 8px;
            color: #1e293b;
        }
        .invoice-meta div {
            margin-bottom: 4px;
        }
        .invoice-meta strong {
            color: #2563eb;
            font-weight: 700;
        }
        .content {
            margin-top: 6px;
        }
        .bill-section {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .bill-to {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding-right: 20px;
        }
        .bill-to-title {
            font-size: 14px;
            font-weight: 700;
            color: #2563eb;
            margin-bottom:  3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .bill-to-content {
            font-size: 8px;
            color: #1e293b;
            line-height: 1.8;
        }
        .bill-to-content strong {
            font-size: 8px;
            display: block;
            margin-bottom:  3px;
        }
        .items-section {
            margin-top: 6px;
        }
        .items-title {
            font-size: 16px;
            font-weight: 700;
            color: #2563eb;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table thead {
            background: #2563eb;
            color: #ffffff;
        }
        .items-table thead th {
            padding: 12px 10px;
            text-align: left;
            font-weight: 700;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .items-table thead th.text-center {
            text-align: center;
        }
        .items-table thead th.text-right {
            text-align: right;
        }
        .items-table tbody tr {
            border-bottom: 1px solid #e5e7eb;
        }
        .items-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .items-table tbody td {
            padding: 12px 10px;
            font-size: 8px;
            color: #1e293b;
        }
        .items-table tbody td.text-center {
            text-align: center;
        }
        .items-table tbody td.text-right {
            text-align: right;
        }
        .totals {
            margin-top: 20px;
            display: table;
            margin-left: auto;
        }
        .totals-box {
            width: 300px;
            border: 1px solid #2563eb;
            border-radius: 8px;
            overflow: hidden;
        }
        .totals-row {
            display: table;
            width: 100%;
            background: #ffffff;
        }
        .totals-row:nth-child(even) {
            background: #f8fafc;
        }
        .totals-label {
            display: table-cell;
            padding: 5px 8px;
            font-size: 8px;
            font-weight: 600;
            color: #475569;
            width: 60%;
            border-bottom: 1px solid #e5e7eb;
        }
        .totals-value {
            display: table-cell;
            padding: 5px 8px;
            font-size: 8px;
            font-weight: 700;
            color: #1e293b;
            text-align: right;
            width: 40%;
            border-bottom: 1px solid #e5e7eb;
        }
        .totals-row:last-child .totals-label,
        .totals-row:last-child .totals-value {
            border-bottom: none;
        }
        .totals-final {
            background: #059669 !important;
            color: #ffffff !important;
        }
        .totals-final.totals-row {
            background: #059669 !important;
        }
        .totals-final .totals-label,
        .totals-final .totals-value {
            color: #ffffff !important;
            font-size: 14px;
            font-weight: 900;
            padding: 15px;
            background: #059669 !important;
            border-bottom: none !important;
        }
        .footer {
            margin-top: 20px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            display: table;
            width: 100%;
        }
        .footer-notes {
            display: table-cell;
            width: 65%;
            vertical-align: top;
            font-size: 8px;
            color: #64748b;
        }
        .footer-payment {
            display: table-cell;
            width: 35%;
            vertical-align: top;
            text-align: right;
            font-size: 8px;
            color: #1e293b;
        }
        .footer-payment strong {
            color: #2563eb;
        }
    </style>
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

    <div class="container">
        @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'FACTURE', 'document_code' => $code_document ?? $document->code_facture, 'document' => $document, 'entreprise' => $entreprise])

        <!-- CONTENT -->
        <div class="content">
            {{-- Notes d'impression --}}
            @if($document->commentaire_impression)
                <div style="margin-bottom: 20px; padding: 12px; background: #f9fafb; border: 1px solid #d1d5db; border-left: 4px solid #2563eb; border-radius: 3px;">
                    <div style="font-size: 8px; line-height: 1.6; color: #1e293b;">
                        {!! $document->commentaire_impression !!}
                    </div>
                </div>
            @endif

            <div class="bill-section">
                <div class="bill-to">
                    <div class="bill-to-title">Facturer à</div>
                    <div class="bill-to-content">
                        <strong>{{ $document->client->nom ?? $document->acheteur ?? 'Client' }}</strong>
                        @if($document->client && $document->client->adresse)
                            {{ $document->client->adresse }}<br>
                        @endif
                        @if($document->client && $document->client->telephone)
                            Tél: {{ $document->client->telephone }}<br>
                        @endif
                        @if($document->client && $document->client->nui)
                            NUI: {{ $document->client->nui }}<br>
                        @endif
                        @if($document->client && $document->client->rcc)
                            RCC: {{ $document->client->rcc }}
                        @endif
                    </div>
                </div>
            </div>

            <!-- ITEMS -->
            <div class="items-section">
                <div class="items-title">Détail des articles</div>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 45%;">Désignation</th>
                            <th class="text-center" style="width: 10%;">Qté</th>
                            <th class="text-right" style="width: 20%;">Prix unitaire</th>
                            <th class="text-right" style="width: 20%;">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $index = 1;
                            $totalHT = 0;
                            $totalTVA = 0;
                            $totalTTC = 0;
                            $totalLigneAffiche = 0;
                            $lignes = $document->lignes ?? collect();
                        @endphp
                        @forelse($lignes as $ligne)
                            @php
                                $quantite = $ligne->quantite ?? 0;
                                $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
                                $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                                $prixUnitaireHt = $ligne->prix_vente_ht ?? 0;
                                // Le montant HT est déjà calculé et stocké, pas besoin de recalculer avec le multiplicateur
                                $ligneHT = $ligne->montant_ht ?? $ligne->total_ligne_ht ?? ($quantite * $prixUnitaireHt);
                                $tauxTVA = $ligne->tva ?? $document->tva ?? 0;
                                $ligneTVA = $ligne->montant_tva ?? ($ligneHT * ($tauxTVA / 100));
                                $ligneTTC = $ligne->montant_ttc ?? $ligne->total_ligne_ttc ?? ($ligneHT + $ligneTVA);

                                $montantLigneAffiche = (float) ($ligne->montant_ttc ?? $ligne->total_ligne_ttc ?? 0);
                                if ($montantLigneAffiche <= 0) {
                                    $montantLigneAffiche = (float) $ligneHT;
                                }
                                $prixUnitaire = $quantite > 0 ? $montantLigneAffiche / $quantite : (float) $prixUnitaireHt;

                                $totalHT += $ligneHT;
                                $totalTVA += $ligneTVA;
                                $totalTTC += $ligneTTC;
                                $totalLigneAffiche += $montantLigneAffiche;
                                
                                // Calculer le nombre de pièces pour l'affichage (si c'est un pack)
                                $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                                $uniteAffichage = trim((string) ($ligne->unite ?? ''))
                                    ?: \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                            @endphp
                            <tr>
                                <td>{{ $index++ }}</td>
                                <td>
                                    <strong>{{ $ligne->designation ?? $ligne->nom ?? $ligne->article->nom ?? 'Article' }}</strong>
                                    @if($ligne->description)
                                        <br><span style="font-size: 8px; color: #64748b;">{{ Str::limit($ligne->description, 70) }}</span>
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
                                <td class="text-right">{{ number_format($prixUnitaire, 0, ',', ' ') }} FCFA</td>
                                <td class="text-right"><strong>{{ number_format($montantLigneAffiche, 0, ',', ' ') }} FCFA</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 20px; color: #94a3b8;">
                                    Aucun article enregistré
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- TOTALS -->
                <div class="totals">
                    <div class="totals-box">
                        @php
                            $tauxTVA = $document->tva ?? 0;
                            $montantTVA = $document->montant_tva ?? $totalTVA;
                            $facturationTTC = \App\Models\ParametreFacturation::isFacturationTTC();
                            $baseRemise = $facturationTTC
                                ? $lignes->sum(fn ($ligne) => (float) ($ligne->montant_ttc ?? $ligne->total_ligne_ttc ?? 0))
                                : $lignes->sum(fn ($ligne) => (float) ($ligne->montant_ht ?? $ligne->total_ligne_ht ?? 0));
                            $remiseConfiguree = $document->remiseSelectionnee;
                            $typeRemise = $remiseConfiguree->type_remise ?? 'pourcentage';
                            $tauxRemise = (float) ($document->remise ?? 0);
                            $montantRemise = $typeRemise === 'montant_fixe'
                                ? (float) ($remiseConfiguree->taux_remise ?? 0)
                                : $baseRemise * ($tauxRemise / 100);
                            $tauxEscompte = (float) ($document->escompte ?? 0);
                            $montantEscompte = max(0, $baseRemise - $montantRemise) * ($tauxEscompte / 100);
                            $brutAffiche = $totalLigneAffiche > 0 ? $totalLigneAffiche : ($document->total_ht ?? $totalHT);
                            $netAffiche = max(0, $brutAffiche - $montantRemise + $montantEscompte);
                            $totalTtcAffiche = $document->total_ttc ?? $totalTTC ?? $netAffiche;
                        @endphp
                        <div class="totals-row">
                            <div class="totals-label">{{ ($tauxRemise > 0 || $tauxEscompte > 0) ? 'Total brut' : 'Montant HT' }}</div>
                            <div class="totals-value">{{ number_format($brutAffiche, 0, ',', ' ') }} FCFA</div>
                        </div>
                        @if($montantRemise > 0)
                        <div class="totals-row">
                            <div class="totals-label">
                                {{ $typeRemise === 'montant_fixe' ? 'Remise fixe' : 'Remise (' . \App\Support\NumberDisplay::format($tauxRemise, 2, ',', ' ') . '%)' }}
                            </div>
                            <div class="totals-value">- {{ number_format($montantRemise, 0, ',', ' ') }} FCFA</div>
                        </div>
                        @endif
                        @if($montantEscompte > 0)
                        <div class="totals-row">
                            <div class="totals-label">Escompte ({{ \App\Support\NumberDisplay::format($tauxEscompte, 2, ',', ' ') }}%)</div>
                            <div class="totals-value">+ {{ number_format($montantEscompte, 0, ',', ' ') }} FCFA</div>
                        </div>
                        @endif
                        @if($tauxRemise > 0 || $tauxEscompte > 0)
                        <div class="totals-row">
                            <div class="totals-label">Total net</div>
                            <div class="totals-value">{{ number_format($netAffiche, 0, ',', ' ') }} FCFA</div>
                        </div>
                        @endif
                        @if($tauxTVA > 0)
                        <div class="totals-row">
                            <div class="totals-label">TVA ({{ number_format($tauxTVA, 0, ',', ' ') }}%)</div>
                            <div class="totals-value">{{ number_format($montantTVA, 0, ',', ' ') }} FCFA</div>
                        </div>
                        @endif
                        @if(($document->montant_precompte ?? 0) > 0)
                        <div class="totals-row">
                            <div class="totals-label">Précompte</div>
                            <div class="totals-value">{{ number_format($document->montant_precompte, 0, ',', ' ') }} FCFA</div>
                        </div>
                        @endif
                        @if(($document->acompte ?? 0) > 0)
                        <div class="totals-row">
                            <div class="totals-label">Acompte</div>
                            <div class="totals-value">- {{ number_format($document->acompte, 0, ',', ' ') }} FCFA</div>
                        </div>
                        @endif
                        <div style="display: table; width: 100%; background-color: #059669; color: #ffffff;">
                            <div style="display: table-cell; padding: 15px; font-size: 14px; font-weight: 900; color: #ffffff; width: 60%; background-color: #059669;">TOTAL TTC</div>
                            <div style="display: table-cell; padding: 15px; font-size: 14px; font-weight: 900; color: #ffffff; text-align: right; width: 40%; background-color: #059669;">{{ number_format($totalTtcAffiche, 0, ',', ' ') }} FCFA</div>
                        </div>
                        <div style="display: table; width: 100%; padding: 8px 15px; font-size: 8px; color: #475569; background: #f8fafc; border: 1px solid #e5e7eb; border-top: none;">
                            <strong>Montant en lettres :</strong> {{ montant_en_lettres($totalTtcAffiche) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>


        @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
    </div>
</body>
</html>
