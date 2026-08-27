<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon d'Entrée en Stock - {{ $entree->numero }} - ExcelTax Safe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; line-height: 1.4; }
        .section { margin: 10px 0; padding: 8px; border: 1px solid #e5e7eb; border-radius: 4px; }
        .section-title { font-size: 11px; font-weight: bold; color: #2563eb; margin-bottom: 6px; border-bottom: 2px solid #2563eb; padding-bottom: 4px; }
        .info-row { display: flex; justify-content: space-between; padding: 3px 0; border-bottom: 1px solid #f3f4f6; }
        .info-label { font-weight: bold; color: #6b7280; }
        .info-value { color: #1f2937; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 8px; }
        table th { background-color: #2563eb; color: white; padding: 5px; text-align: left; font-size: 8px; }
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

@include("pdf.partials.headers.{$modeleHeader}", ['document_title' => "BON D'ENTRÉE DE STOCK", 'document_code' => $code_document ?? $entree->numero, 'entreprise' => $entreprise])

<div class="section">
    <div class="section-title">📋 Informations générales</div>
    <div class="info-row">
        <span class="info-label">N° Bon:</span>
        <span class="info-value">{{ $entree->numero }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Date:</span>
        <span class="info-value">{{ $entree->date_entree ? $entree->date_entree->format('d/m/Y') : 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Motif:</span>
        <span class="info-value">{{ $entree->motif ?? 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Agence/Entrepôt:</span>
        <span class="info-value">{{ $entree->entrepot->libelle ?? 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Statut:</span>
        <span class="info-value">
            <span class="badge {{ $getStatutClass($entree->statut) }}">{{ $getStatutLabel($entree->statut) }}</span>
        </span>
    </div>
</div>

@if($entree->lignes && $entree->lignes->count() > 0)
<div class="section">
    <div class="section-title">📦 Articles</div>
    <table>
        <thead>
            <tr>
                <th>Article</th>
                <th style="text-align: right;">Quantité</th>
                <th style="text-align: right;">Prix unitaire</th>
                <th style="text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($entree->lignes as $ligne)
            <tr>
                <td>{{ $ligne->article->nom ?? 'N/A' }}</td>
                <td style="text-align: right;">{{ $formaterQuantiteAvecUnite($ligne) }}</td>
                <td style="text-align: right;">{{ number_format($ligne->prix_achat ?? 0, 0, ',', ' ') }} FCFA</td>
                <td style="text-align: right;">{{ number_format(($ligne->quantite ?? 0) * ($ligne->prix_achat ?? 0), 0, ',', ' ') }} FCFA</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="section">
    <div class="section-title">🔄 Traçabilité</div>
    <div class="info-row">
        <span class="info-label">Créé le:</span>
        <span class="info-value">{{ $entree->created_at ? $entree->created_at->format('d/m/Y H:i') : 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Modifié le:</span>
        <span class="info-value">{{ $entree->updated_at ? $entree->updated_at->format('d/m/Y H:i') : 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Créé par:</span>
        <span class="info-value">{{ $entree->createurUtilisateur->name ?? 'Non disponible' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Modifié par:</span>
        <span class="info-value">{{ $entree->modificateurUtilisateur->name ?? 'Non disponible' }}</span>
    </div>
    @if($entree->statut === 'validee' && $entree->valideur)
    <div class="info-row">
        <span class="info-label">Validée par:</span>
        <span class="info-value">{{ $entree->valideur->name ?? 'N/A' }}</span>
    </div>
    <div class="info-row">
        <span class="info-label">Date de validation:</span>
        <span class="info-value">{{ $entree->date_validation ? $entree->date_validation->format('d/m/Y H:i') : 'N/A' }}</span>
    </div>
    @endif
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
