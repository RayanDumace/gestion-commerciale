<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche Mouvement - ExcelTax Safe X-I</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .section { margin: 10px 0; padding: 5px; border: 1px solid #000; }
        .section-title { font-size: 8px; font-weight: bold; color: #2563eb; margin-bottom: 4px; padding-bottom: 4px; border-bottom: 2px solid #2563eb; }
        .info-row { display: table; width: 100%; margin: 4px 0; }
        .info-label { display: table-cell; width: 40%; font-weight: bold; }
        .info-value { display: table-cell; width: 60%; }
        .article-info { background: #f9fafb; padding: 5px; margin: 8px 0; border-left: 3px solid #2563eb; border: 1px solid #000; }
        .article-info h3 { font-size: 8px; color: #2563eb; margin-bottom: 4px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .entree { background-color: #d1fae5; }
        .sortie { background-color: #fee2e2; }
        @page { margin: 10mm 25mm 20mm 25mm; }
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
    
    // Calculer le montant TTC
    $montant_ttc = ($data['montant_ht'] ?? 0) * (1 + (($data['taux_tva'] ?? 0) / 100));
    
    // Formater les dates
    $date_mouvement = $mouvement->date ?? $mouvement->date_entree ?? $mouvement->date_sortie ?? $mouvement->created_at ?? now();
    if (is_string($date_mouvement)) {
        $date_mouvement = \Carbon\Carbon::parse($date_mouvement);
    } elseif (!$date_mouvement instanceof \Carbon\Carbon) {
        $date_mouvement = \Carbon\Carbon::now();
    }
@endphp

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'FICHE DE MOUVEMENT DE STOCK', 'document_code' => $code_document ?? 'FICHE-MVT-' . date('Ymd'), 'entreprise' => $entreprise])
    
    @if(isset($article))
    <div class="article-info">
        <h3>Article : {{ $article->nom ?? '-' }}</h3>
        <p style="font-size: 8px;"><strong>Code:</strong> {{ $article->code ?? '-' }} | <strong>Stock actuel:</strong> {{ \App\Support\NumberDisplay::format($article->stock_actuel ?? 0, 2, ',', ' ') }} {{ $article->unite ?? 'pce' }}</p>
    </div>
    @endif
    
    <!-- Informations Générales -->
    <div class="section {{ ($mouvement->type ?? 'entree') === 'entree' ? 'entree' : 'sortie' }}">
        <div class="section-title">📊 Informations Générales</div>
        <div class="info-row">
            <div class="info-label">Type:</div>
            <div class="info-value">
                @if(($mouvement->type ?? 'entree') === 'entree')
                    📥 Entrée
                @else
                    📤 Sortie
                @endif
            </div>
        </div>
        <div class="info-row">
            <div class="info-label">N° Bon:</div>
            <div class="info-value"><strong>{{ $mouvement->numero ?? '-' }}</strong></div>
        </div>
        <div class="info-row">
            <div class="info-label">Date:</div>
            <div class="info-value">{{ $date_mouvement->format('d/m/Y H:i') }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Article:</div>
            <div class="info-value">{{ $article->nom ?? '-' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Quantité:</div>
            @php
                $multiplicateurConditionnement = \App\Support\DocumentUnitFormatter::multiplicateurConditionnement($article);
                $conditionnementArticle = \App\Support\DocumentUnitFormatter::conditionnement($article);
                $libelleQuantite = \App\Support\DocumentUnitFormatter::libelle($article);
            @endphp
            <div class="info-value"><strong>{{ \App\Support\DocumentUnitFormatter::formaterNombre((float) ($data['quantite'] ?? 0)) }} {{ $libelleQuantite }}</strong>
                @if(($data['quantite'] ?? 0) > 0 && $multiplicateurConditionnement > 1)
                    <span style="font-size: 7px;">({{ \App\Support\DocumentUnitFormatter::formaterNombre((float) (($data['quantite'] ?? 0) / $multiplicateurConditionnement)) }} {{ $conditionnementArticle }})</span>
                @endif
            </div>
        </div>
        <div class="info-row">
            <div class="info-label">Entrepôt:</div>
            <div class="info-value">{{ $mouvement->entrepot->libelle ?? $mouvement->entrepot->nom ?? '-' }}</div>
        </div>
    </div>

    <!-- Informations Financières -->
    <div class="section">
        <div class="section-title">💰 Informations Financières</div>
        <div class="info-row">
            <div class="info-label">Prix unitaire:</div>
            <div class="info-value text-right">{{ \App\Support\NumberDisplay::format($data['prix_unitaire'] ?? 0, 2, ',', ' ') }} FCFA</div>
        </div>
        <div class="info-row">
            <div class="info-label">Montant HT:</div>
            <div class="info-value text-right"><strong>{{ \App\Support\NumberDisplay::format($data['montant_ht'] ?? 0, 2, ',', ' ') }} FCFA</strong></div>
        </div>
        <div class="info-row">
            <div class="info-label">Taux TVA:</div>
            <div class="info-value text-right">{{ ($data['taux_tva'] ?? 0) > 0 ? \App\Support\NumberDisplay::format($data['taux_tva'], 2, ',', ' ') . '%' : '-' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Montant TTC:</div>
            <div class="info-value text-right"><strong>{{ \App\Support\NumberDisplay::format($montant_ttc, 2, ',', ' ') }} FCFA</strong></div>
        </div>
    </div>

    <!-- Détails spécifiques selon le type -->
    @if(($mouvement->type ?? 'entree') === 'entree')
    <div class="section entree">
        <div class="section-title">📥 Détails de l'Entrée</div>
        <div class="info-row">
            <div class="info-label">Motif:</div>
            <div class="info-value">{{ $mouvement->motif ?? 'Non spécifié' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Fournisseur:</div>
            <div class="info-value">{{ $mouvement->fournisseur ?? '-' }}</div>
        </div>
        @php
            $numero_facture = $mouvement->numero_facture ?? $mouvement->numero_facture_fournisseur ?? null;
            $date_facture = $mouvement->date_facture ?? $mouvement->date_facture_fournisseur ?? null;
        @endphp
        @if($numero_facture)
        <div class="info-row">
            <div class="info-label">N° Facture:</div>
            <div class="info-value">{{ $numero_facture }}</div>
        </div>
        @endif
        @if($date_facture)
        <div class="info-row">
            <div class="info-label">Date facture:</div>
            <div class="info-value">
                @php
                    $date_facture_obj = is_string($date_facture) ? \Carbon\Carbon::parse($date_facture) : $date_facture;
                @endphp
                {{ $date_facture_obj->format('d/m/Y') }}
            </div>
        </div>
        @endif
    </div>
    @else
    <div class="section sortie">
        <div class="section-title">📤 Détails de la Sortie</div>
        <div class="info-row">
            <div class="info-label">Motif:</div>
            <div class="info-value">{{ $mouvement->motif ?? 'Non spécifié' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Client:</div>
            <div class="info-value">{{ $mouvement->client ?? $mouvement->client_nom ?? '-' }}</div>
        </div>
        @if(isset($mouvement->numero_facture) && $mouvement->numero_facture)
        <div class="info-row">
            <div class="info-label">N° Facture:</div>
            <div class="info-value">{{ $mouvement->numero_facture }}</div>
        </div>
        @endif
        @if(isset($mouvement->date_facture) && $mouvement->date_facture)
        <div class="info-row">
            <div class="info-label">Date facture:</div>
            <div class="info-value">
                @php
                    $date_facture_obj = is_string($mouvement->date_facture) ? \Carbon\Carbon::parse($mouvement->date_facture) : $mouvement->date_facture;
                @endphp
                {{ $date_facture_obj->format('d/m/Y') }}
            </div>
        </div>
        @endif
        @if(isset($mouvement->mode_paiement) && $mouvement->mode_paiement)
        <div class="info-row">
            <div class="info-label">Mode de paiement:</div>
            <div class="info-value">{{ $mouvement->mode_paiement }}</div>
        </div>
        @endif
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
