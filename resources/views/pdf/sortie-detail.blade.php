<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de Sortie en Stock - {{ $sortie->numero }} - ExcelTax Safe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; line-height: 1.4; }
        .section { margin: 10px 0; padding: 8px; border: 1px solid #e5e7eb; border-radius: 4px; }
        .section-title { font-size: 11px; font-weight: bold; color: #dc2626; margin-bottom: 6px; border-bottom: 2px solid #dc2626; padding-bottom: 4px; }
        .info-row { display: flex; justify-content: space-between; padding: 3px 0; border-bottom: 1px solid #f3f4f6; }
        .info-label { font-weight: bold; color: #6b7280; }
        .info-value { color: #1f2937; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 8px; }
        table th { background-color: #dc2626; color: white; padding: 5px; text-align: left; font-size: 8px; }
        table td { padding: 4px; border-bottom: 1px solid #e5e7eb; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 7px; font-weight: bold; }
        .badge-success { background-color: #d1fae5; color: #065f46; }
        .badge-warning { background-color: #fef3c7; color: #92400e; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; }
        @page { margin: 10mm 8mm 10mm 8mm; }
    </style>
</head>
<body>
    
@php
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

    $getStatutLabel = function($statut) {
        $statuts = [
            'en_attente' => 'En attente',
            'validee' => 'Validée',
            'rejetee' => 'Rejetée'
        ];
        return $statuts[$statut] ?? $statut;
    };

    $getStatutClass = function($statut) {
        $classes = [
            'en_attente' => 'badge-warning',
            'validee' => 'badge-success',
            'rejetee' => 'badge-danger'
        ];
        return $classes[$statut] ?? 'badge';
    };

    // Fonction pour calculer le nombre de pièces à partir du conditionnement
    $calculerQuantitePieces = function($quantite, $conditionnement) {
        if (!$conditionnement) return $quantite;
        if (preg_match('/P(\d+)/i', $conditionnement, $matches)) {
            $piecesParPack = (int)$matches[1];
            return $quantite * $piecesParPack;
        }
        return $quantite;
    };

    // Fonction pour formater la quantité avec l'unité appropriée (pièce ou pack)
    $formaterQuantiteAvecUnite = function($ligne) use ($calculerQuantitePieces) {
        $quantiteStockee = floatval($ligne->quantite ?? 0);
        if ($quantiteStockee == 0) return '0';
        
        // Récupérer le conditionnement de l'article
        $conditionnement = $ligne->article->conditionnement ?? null;
        
        // La quantité stockée est toujours en pièces (convertie avant sauvegarde)
        // Pour déterminer si c'était un pack ou une pièce, vérifier si la quantité est divisible par le conditionnement
        $piecesParPack = 0;
        if ($conditionnement && preg_match('/P(\d+)/i', $conditionnement, $matches)) {
            $piecesParPack = (int)$matches[1];
        }
        
        // Si on a un conditionnement et que la quantité est divisible par le nombre de pièces par pack,
        // alors c'était probablement un pack
        $estPack = $piecesParPack > 0 && fmod($quantiteStockee, $piecesParPack) == 0;
        
        if ($estPack) {
            // C'était un pack, calculer le nombre de packs
            $nombrePacks = $quantiteStockee / $piecesParPack;
            $packsFormates = number_format($nombrePacks, 2, ',', ' ');
            $piecesFormatees = number_format($quantiteStockee, 0, ',', ' ');
            
            return $packsFormates . ' pack' . ($nombrePacks > 1 ? 's' : '') . ' (' . $piecesFormatees . ' pièce' . ($quantiteStockee > 1 ? 's' : '') . ')';
        } else {
            // C'était une pièce (ou quantité non divisible par le conditionnement)
            $quantiteFormatee = number_format($quantiteStockee, 2, ',', ' ');
            return $quantiteFormatee . ' pièce' . ($quantiteStockee > 1 ? 's' : '');
        }
    };
@endphp

@include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'BON DE SORTIE DE STOCK', 'document_code' => $code_document ?? $sortie->numero, 'entreprise' => $entreprise])

<div class="section">
    <div class="section-title">📋 Informations générales</div>
    <div class="info-row">
        <span class="info-label">N° Bon:</span>
        <span class="info-value">{{ $sortie->numero }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Date:</span>
        <span class="info-value">{{ $sortie->date_sortie ? $sortie->date_sortie->format('d/m/Y') : 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Motif:</span>
        <span class="info-value">{{ $sortie->motif ?? 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Agence/Entrepôt:</span>
        <span class="info-value">{{ $sortie->entrepot->libelle ?? 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Statut:</span>
        <span class="info-value">
            <span class="badge {{ $getStatutClass($sortie->statut) }}">{{ $getStatutLabel($sortie->statut) }}</span>
        </span>
    </div>
</div>

@if(
    $sortie->service_demandeur ||
    $sortie->responsable_service ||
    $sortie->type_usage ||
    $sortie->justification ||
    $sortie->client ||
    $sortie->numero_commande ||
    $sortie->mode_livraison ||
    $sortie->numero_facture ||
    $sortie->mode_paiement ||
    $sortie->responsable_transfert ||
    $sortie->motif_transfert ||
    $sortie->type_correction ||
    $sortie->commentaire_correction ||
    $sortie->commentaire
)
<div class="section">
    <div class="section-title">Détails du bon de sortie</div>

    @if($sortie->service_demandeur)
    <div class="info-row">
        <span class="info-label">Service demandeur:</span>
        <span class="info-value">{{ $sortie->service_demandeur }}</span>
    </div>
    @endif
    @if($sortie->responsable_service)
    <div class="info-row">
        <span class="info-label">Responsable du service:</span>
        <span class="info-value">{{ $sortie->responsable_service }}</span>
    </div>
    @endif
    @if($sortie->type_usage)
    <div class="info-row">
        <span class="info-label">Type d'usage:</span>
        <span class="info-value">{{ $sortie->type_usage }}</span>
    </div>
    @endif
    @if($sortie->justification)
    <div class="info-row">
        <span class="info-label">Justification:</span>
        <span class="info-value">{{ $sortie->justification }}</span>
    </div>
    @endif
    @if($sortie->client)
    <div class="info-row">
        <span class="info-label">Client:</span>
        <span class="info-value">{{ $sortie->client }}</span>
    </div>
    @endif
    @if($sortie->numero_commande)
    <div class="info-row">
        <span class="info-label">N° commande:</span>
        <span class="info-value">{{ $sortie->numero_commande }}</span>
    </div>
    @endif
    @if($sortie->mode_livraison)
    <div class="info-row">
        <span class="info-label">Mode de livraison:</span>
        <span class="info-value">{{ $sortie->mode_livraison }}</span>
    </div>
    @endif
    @if($sortie->numero_facture)
    <div class="info-row">
        <span class="info-label">N° facture:</span>
        <span class="info-value">{{ $sortie->numero_facture }}</span>
    </div>
    @endif
    @if($sortie->date_facture)
    <div class="info-row">
        <span class="info-label">Date de facture:</span>
        <span class="info-value">{{ $sortie->date_facture->format('d/m/Y') }}</span>
    </div>
    @endif
    @if($sortie->mode_paiement)
    <div class="info-row">
        <span class="info-label">Mode de paiement:</span>
        <span class="info-value">{{ $sortie->mode_paiement }}</span>
    </div>
    @endif
    @if($sortie->entrepotDestination)
    <div class="info-row">
        <span class="info-label">Agence de destination:</span>
        <span class="info-value">{{ $sortie->entrepotDestination->libelle }}</span>
    </div>
    @endif
    @if($sortie->responsable_transfert)
    <div class="info-row">
        <span class="info-label">Responsable du transfert:</span>
        <span class="info-value">{{ $sortie->responsable_transfert }}</span>
    </div>
    @endif
    @if($sortie->date_transfert)
    <div class="info-row">
        <span class="info-label">Date du transfert:</span>
        <span class="info-value">{{ $sortie->date_transfert->format('d/m/Y') }}</span>
    </div>
    @endif
    @if($sortie->motif_transfert)
    <div class="info-row">
        <span class="info-label">Motif du transfert:</span>
        <span class="info-value">{{ $sortie->motif_transfert }}</span>
    </div>
    @endif
    @if($sortie->type_correction)
    <div class="info-row">
        <span class="info-label">Type de correction:</span>
        <span class="info-value">{{ $sortie->type_correction }}</span>
    </div>
    @endif
    @if($sortie->responsable_correction)
    <div class="info-row">
        <span class="info-label">Responsable de la correction:</span>
        <span class="info-value">{{ $sortie->responsable_correction }}</span>
    </div>
    @endif
    @if($sortie->date_constat)
    <div class="info-row">
        <span class="info-label">Date du constat:</span>
        <span class="info-value">{{ $sortie->date_constat->format('d/m/Y') }}</span>
    </div>
    @endif
    @if($sortie->commentaire_correction)
    <div class="info-row">
        <span class="info-label">Commentaire de correction:</span>
        <span class="info-value">{{ $sortie->commentaire_correction }}</span>
    </div>
    @endif
    @if($sortie->commentaire)
    <div class="info-row">
        <span class="info-label">Commentaire:</span>
        <span class="info-value">{{ $sortie->commentaire }}</span>
    </div>
    @endif
</div>
@endif

@if($sortie->lignes && $sortie->lignes->count() > 0)
<div class="section">
    <div class="section-title">📦 Articles sortis</div>
    <table>
        <thead>
            <tr>
                <th>Article</th>
                <th>Catégorie</th>
                <th style="text-align: right;">Quantité</th>
                <th style="text-align: right;">Prix unitaire</th>
                <th style="text-align: right;">Remise %</th>
                <th style="text-align: right;">Montant HT</th>
                <th style="text-align: right;">TVA %</th>
                <th style="text-align: right;">Montant TTC</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sortie->lignes as $ligne)
            <tr>
                <td>{{ $ligne->article->nom ?? 'N/A' }}</td>
                <td>{{ $ligne->article->categorie->libelle ?? '-' }}</td>
                <td style="text-align: right;">{{ $formaterQuantiteAvecUnite($ligne) }}</td>
                <td style="text-align: right;">{{ number_format($ligne->prix_vente_ht ?? 0, 0, ',', ' ') }} FCFA</td>
                <td style="text-align: right;">{{ $ligne->remise ?? 0 }}%</td>
                <td style="text-align: right;">{{ number_format(($ligne->quantite ?? 0) * ($ligne->prix_vente_ht ?? 0) * (1 - ($ligne->remise ?? 0) / 100), 0, ',', ' ') }} FCFA</td>
                <td style="text-align: right;">{{ $ligne->tva ?? 0 }}%</td>
                <td style="text-align: right;">{{ number_format((($ligne->quantite ?? 0) * ($ligne->prix_vente_ht ?? 0) * (1 - ($ligne->remise ?? 0) / 100)) * (1 + ($ligne->tva ?? 0) / 100), 0, ',', ' ') }} FCFA</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

@if($sortie->statut === 'validee' && $sortie->valideur)
<div class="section">
    <div class="section-title">🔄 Traçabilité</div>
    <div class="info-row">
        <span class="info-label">Validée par:</span>
        <span class="info-value">{{ $sortie->valideur->name ?? 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Date de validation:</span>
        <span class="info-value">{{ $sortie->date_validation ? $sortie->date_validation->format('d/m/Y H:i') : 'N/A' }}</span>
    </div>
</div>
@endif

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
