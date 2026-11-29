<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails Catégorie - {{ $categorie->code }} - ExcelTax Safe</title>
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

@include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'DÉTAILS CATÉGORIE D\'ARTICLES', 'document_code' => $code_document ?? 'CAT-DET-' . date('Ymd'), 'entreprise' => $entreprise])

<div style="margin: 5px 0;">
    <!-- Informations de base -->
    <div class="section">
        <div class="section-title">📋 Informations de base</div>
        <div class="info-row">
            <span class="info-label">Code:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace; font-weight: bold;">{{ $categorie->code }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Libellé:</span>
            <span class="info-value" style="font-weight: bold;">{{ $categorie->libelle }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Type d'élément:</span>
            <span class="info-value">{{ $getTypeLabel($categorie->type_element) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Conditionnement:</span>
            <span class="info-value">{{ $categorie->conditionnement ?? 'Non spécifié' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Statut:</span>
            <span class="info-value">
                <span class="badge {{ $categorie->actif ? 'badge-success' : 'badge-danger' }}">
                    {{ $categorie->actif ? 'Actif' : 'Inactif' }}
                </span>
            </span>
        </div>
        @if($categorie->description)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Description:</span>
            <span class="info-value" style="text-align: justify;">{{ $categorie->description }}</span>
        </div>
        @endif
    </div>

    <!-- Informations ERP -->
    <div class="section">
        <div class="section-title">📊 Informations ERP</div>
        <div class="info-row">
            <span class="info-label">Catégorie parente:</span>
            <span class="info-value">{{ $categorie->categorieParente ? $categorie->categorieParente->code . ' - ' . $categorie->categorieParente->libelle : 'Aucune' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Responsable:</span>
            <span class="info-value">{{ $categorie->responsable ? $categorie->responsable->name : 'Non assigné' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Niveau hiérarchique:</span>
            <span class="info-value">{{ $categorie->niveau_hierarchique ?? 1 }}</span>
        </div>
    </div>

    <!-- Gestion des stocks -->
    <div class="section">
        <div class="section-title">📦 Gestion des stocks</div>
        <div class="info-row">
            <span class="info-label">Seuil d'alerte:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($categorie->seuil_alerte ?? 0, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Stock maximum:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($categorie->stock_maximum ?? 0, 3) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Conditions de stockage:</span>
            <span class="info-value">{{ $categorie->conditions_stockage ?? 'Aucune condition spéciale' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Durée de conservation:</span>
            <span class="info-value">{{ $categorie->duree_conservation ?? 0 }} jours</span>
        </div>
    </div>

    <!-- Synchronisation et traçabilité -->
    <div class="section">
        <div class="section-title">🔄 Synchronisation & Traçabilité</div>
        <div class="info-row">
            <span class="info-label">Synchronisation ERP:</span>
            <span class="info-value">
                <span class="badge {{ $categorie->synchronisation_erp ? 'badge-success' : 'badge-danger' }}">
                    {{ $categorie->synchronisation_erp ? 'Activée' : 'Désactivée' }}
                </span>
            </span>
        </div>
        <div class="info-row">
            <span class="info-label">Date de création:</span>
            <span class="info-value">{{ $categorie->created_at ? $categorie->created_at->format('d/m/Y H:i') : 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Créé par:</span>
            <span class="info-value">{{ $categorie->createdBy ? $categorie->createdBy->name : 'Non disponible' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Dernière modification:</span>
            <span class="info-value">{{ $categorie->updated_at ? $categorie->updated_at->format('d/m/Y H:i') : 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Modifié par:</span>
            <span class="info-value">{{ $categorie->updatedBy ? $categorie->updatedBy->name : 'Non disponible' }}</span>
        </div>
    </div>

    <!-- Notes et tags -->
    @if($categorie->tags || $categorie->notes_internes)
    <div class="section">
        <div class="section-title">📝 Notes et tags</div>
        @if($categorie->tags)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Tags:</span>
            <span class="info-value">{{ $categorie->tags }}</span>
        </div>
        @endif
        @if($categorie->notes_internes)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Notes internes:</span>
            <span class="info-value" style="text-align: justify;">{{ $categorie->notes_internes }}</span>
        </div>
        @endif
    </div>
    @endif

    <!-- Statistiques -->
    <div class="section">
        <div class="section-title">📊 Statistiques</div>
        <div class="info-row">
            <span class="info-label">Nombre d'articles:</span>
            <span class="info-value" style="font-weight: bold; font-size: 10px;">{{ $categorie->articles->count() ?? 0 }}</span>
        </div>
    </div>
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
