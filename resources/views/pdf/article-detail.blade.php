<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails Article - {{ $article->code }} - ExcelTax Safe</title>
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
        .badge-danger { background-color: #fee2e2; color: #991b1b; }
        .badge-info { background-color: #dbeafe; color: #1e40af; }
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

    // Fonctions helper
    $getTypeLabel = function($type) {
        $types = [
            'marchandise' => '🛍️ Marchandise',
            'matiere_premiere' => '🏭 Matière Première',
            'produit_fini' => '🏭 Produit Fini',
            'emballage' => '📦 Emballage',
            'service' => '🛠️ Service',
            'autre' => '📋 Autre'
        ];
        return $types[$type] ?? $type;
    };
@endphp

@include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'DÉTAILS ARTICLE', 'document_code' => $code_document ?? 'ART-DET-' . date('Ymd'), 'entreprise' => $entreprise])

<div style="margin: 5px 0;">
    <!-- Informations de base -->
    <div class="section">
        <div class="section-title">📋 Informations de base</div>
        <div class="info-row">
            <span class="info-label">Code:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace; font-weight: bold;">{{ $article->code }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Nom:</span>
            <span class="info-value" style="font-weight: bold;">{{ $article->nom }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Type:</span>
            <span class="info-value">{{ $getTypeLabel($article->type) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Catégorie:</span>
            <span class="info-value">{{ $article->categorie ? $article->categorie->libelle : 'Non catégorisé' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Unité:</span>
            <span class="info-value">{{ $article->unite ?? 'Non spécifié' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Conditionnement:</span>
            <span class="info-value">{{ $article->conditionnement ?? 'Non spécifié' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Statut:</span>
            <span class="info-value">
                <span class="badge {{ $article->actif ? 'badge-success' : 'badge-danger' }}">
                    {{ $article->actif ? 'Actif' : 'Inactif' }}
                </span>
            </span>
        </div>
        @if($article->description)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Description:</span>
            <span class="info-value" style="text-align: justify;">{{ $article->description }}</span>
        </div>
        @endif
    </div>

    <!-- Prix -->
    <div class="section">
        <div class="section-title">💰 Prix et tarification</div>
        <div class="info-row">
            <span class="info-label">Prix d'achat:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->prix_achat ?? 0, 2) }} FCFA</span>
        </div>
        <div class="info-row">
            <span class="info-label">Prix Grossiste:</span>
            <span class="info-value" style="font-weight: bold;">{{ \App\Support\NumberDisplay::format($article->prix_grossiste ?? 0, 2) }} FCFA</span>
        </div>
        <div class="info-row">
            <span class="info-label">Prix Détaillant:</span>
            <span class="info-value" style="font-weight: bold;">{{ \App\Support\NumberDisplay::format($article->prix_detailant ?? 0, 2) }} FCFA</span>
        </div>
        @if($article->prix_relationnel > 0)
        <div class="info-row">
            <span class="info-label">Prix Relationnel:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->prix_relationnel, 2) }} FCFA</span>
        </div>
        @endif
        @if($article->prix_passager > 0)
        <div class="info-row">
            <span class="info-label">Prix Passager:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->prix_passager, 2) }} FCFA</span>
        </div>
        @endif
        @if($article->prix_supermarche > 0)
        <div class="info-row">
            <span class="info-label">Prix Supermarché:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->prix_supermarche, 2) }} FCFA</span>
        </div>
        @endif
        @if($article->prix_caviste > 0)
        <div class="info-row">
            <span class="info-label">Prix Caviste:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->prix_caviste, 2) }} FCFA</span>
        </div>
        @endif
        @if($article->prix_special > 0)
        <div class="info-row">
            <span class="info-label">Prix Spécial:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->prix_special, 2) }} FCFA</span>
        </div>
        @endif
        @if($article->remise > 0)
        <div class="info-row">
            <span class="info-label">Remise:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->remise, 2) }}%</span>
        </div>
        @endif
    </div>

    <!-- Gestion des stocks -->
    <div class="section">
        <div class="section-title">📦 Gestion des stocks</div>
        <div class="info-row">
            <span class="info-label">Stock actuel:</span>
            <span class="info-value" style="font-weight: bold;">{{ \App\Support\NumberDisplay::format($article->stock_actuel ?? 0, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Stock minimum:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->stock_min ?? 0, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Stock maximum:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->stock_max ?? 0, 2) }}</span>
        </div>
        @if($article->seuil_alerte)
        <div class="info-row">
            <span class="info-label">Seuil d'alerte:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->seuil_alerte, 3) }}</span>
        </div>
        @endif
        @if($article->stock_maximum)
        <div class="info-row">
            <span class="info-label">Stock maximum (ERP):</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($article->stock_maximum, 3) }}</span>
        </div>
        @endif
        @if($article->conditions_stockage)
        <div class="info-row">
            <span class="info-label">Conditions de stockage:</span>
            <span class="info-value">{{ ucfirst($article->conditions_stockage) }}</span>
        </div>
        @endif
        @if($article->localisation)
        <div class="info-row">
            <span class="info-label">Localisation/Agence:</span>
            <span class="info-value">{{ $article->agence ? $article->agence->libelle : 'Non spécifiée' }}</span>
        </div>
        @endif
    </div>

    <!-- Informations ERP -->
    @if($article->categorieMP || $article->responsable || $article->compte_comptable)
    <div class="section">
        <div class="section-title">📊 Informations ERP</div>
        @if($article->categorieMP)
        <div class="info-row">
            <span class="info-label">Catégorie MP:</span>
            <span class="info-value">{{ $article->categorieMP->libelle }}</span>
        </div>
        @endif
        @if($article->responsable)
        <div class="info-row">
            <span class="info-label">Responsable:</span>
            <span class="info-value">{{ $article->responsable->name }}</span>
        </div>
        @endif
        @if($article->compte_comptable)
        <div class="info-row">
            <span class="info-label">Compte comptable:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace;">{{ $article->compte_comptable }}</span>
        </div>
        @endif
        @if($article->compte)
        <div class="info-row">
            <span class="info-label">Compte:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace;">{{ $article->compte }}</span>
        </div>
        @endif
    </div>
    @endif

    <!-- Synchronisation et traçabilité -->
    <div class="section">
        <div class="section-title">🔄 Synchronisation & Traçabilité</div>
        @if($article->source_sync)
        <div class="info-row">
            <span class="info-label">Source de synchronisation:</span>
            <span class="info-value">{{ $article->source_sync }}</span>
        </div>
        @endif
        @if($article->last_sync_at)
        <div class="info-row">
            <span class="info-label">Dernière synchronisation:</span>
            <span class="info-value">{{ \Carbon\Carbon::parse($article->last_sync_at)->format('d/m/Y H:i') }}</span>
        </div>
        @endif
        <div class="info-row">
            <span class="info-label">Date de création:</span>
            <span class="info-value">{{ $article->created_at ? $article->created_at->format('d/m/Y H:i') : 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Créé par:</span>
            <span class="info-value">{{ $article->createdBy ? $article->createdBy->name : 'Non disponible' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Dernière modification:</span>
            <span class="info-value">{{ $article->updated_at ? $article->updated_at->format('d/m/Y H:i') : 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Modifié par:</span>
            <span class="info-value">{{ $article->updatedBy ? $article->updatedBy->name : 'Non disponible' }}</span>
        </div>
    </div>

    <!-- Notes et tags -->
    @if($article->tags || $article->notes_internes)
    <div class="section">
        <div class="section-title">📝 Notes et tags</div>
        @if($article->tags)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Tags:</span>
            <span class="info-value">{{ $article->tags }}</span>
        </div>
        @endif
        @if($article->notes_internes)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Notes internes:</span>
            <span class="info-value" style="text-align: justify;">{{ $article->notes_internes }}</span>
        </div>
        @endif
    </div>
    @endif
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
