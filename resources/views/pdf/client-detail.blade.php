<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails Client - {{ $client->code }} - ExcelTax Safe</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; line-height: 1.4; }
        .section { margin: 10px 0; padding: 8px; border: 1px solid #e5e7eb; border-radius: 4px; }
        .section-title { font-size: 11px; font-weight: bold; color: #2563eb; margin-bottom: 6px; border-bottom: 2px solid #2563eb; padding-bottom: 4px; }
        .info-row { display: flex; justify-content: space-between; padding: 3px 0; border-bottom: 1px solid #f3f4f6; }
        .info-label { font-weight: bold; color: #6b7280; }
        .info-value { color: #1f2937; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 7px; font-weight: bold; }
        .badge-success { background-color: #d1fae5; color: #065f46; }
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

    $getTypeLabel = function($type) {
        $types = [
            'societe' => '🏢 Société',
            'commercial' => '👨‍💼 Commercial',
            'comptoire' => '🏪 Comptoire'
        ];
        return $types[$type] ?? $type;
    };

    $formatMontant = function($montant) {
        return \App\Support\NumberDisplay::format($montant ?? 0, 2, ',', ' ') . ' FCFA';
    };

    $formatDate = function($date) {
        if (!$date) return 'N/A';
        return \Carbon\Carbon::parse($date)->format('d/m/Y H:i');
    };
@endphp

@include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'DÉTAILS CLIENT', 'document_code' => $code_document ?? 'CLI-DET-' . date('Ymd'), 'entreprise' => $entreprise])

<div style="margin: 5px 0;">
    <!-- Informations principales -->
    <div class="section">
        <div class="section-title">👤 Informations Principales</div>
        <div class="info-row">
            <span class="info-label">Code Comptable:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace; font-weight: bold;">{{ $client->code }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Nom:</span>
            <span class="info-value" style="font-weight: bold;">{{ $client->nom }}</span>
        </div>
        @if($client->abrege)
        <div class="info-row">
            <span class="info-label">Abrégé:</span>
            <span class="info-value">{{ $client->abrege }}</span>
        </div>
        @endif
        <div class="info-row">
            <span class="info-label">Type:</span>
            <span class="info-value">{{ $getTypeLabel($client->type) }}</span>
        </div>
        @if($client->categorie)
        <div class="info-row">
            <span class="info-label">Catégorie:</span>
            <span class="info-value">{{ ucfirst($client->categorie) }}</span>
        </div>
        @endif
        <div class="info-row">
            <span class="info-label">Téléphone:</span>
            <span class="info-value">{{ $client->telephone }}</span>
        </div>
        @if($client->email)
        <div class="info-row">
            <span class="info-label">Email:</span>
            <span class="info-value">{{ $client->email }}</span>
        </div>
        @endif
    </div>

    <!-- Informations financières -->
    <div class="section">
        <div class="section-title">💰 Informations Financières</div>
        <div class="info-row">
            <span class="info-label">Remise:</span>
            <span class="info-value">{{ \App\Support\NumberDisplay::format($client->remise ?? 0, 2) }}%</span>
        </div>
        <div class="info-row">
            <span class="info-label">Taux TVA:</span>
            <span class="info-value">{{ $client->tauxTva ? $client->tauxTva->taux_tva . '% (' . $client->tauxTva->libelle . ')' : 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Taux Précompte:</span>
            <span class="info-value">{{ $client->tauxPrecompte ? $client->tauxPrecompte->taux_precompte . '% (' . $client->tauxPrecompte->libelle . ')' : 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Délai échéance:</span>
            <span class="info-value">{{ $client->delai_echeance ?? 30 }} jours</span>
        </div>
        <div class="info-row">
            <span class="info-label">Solde initial:</span>
            <span class="info-value">{{ $formatMontant($client->solde) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Crédit autorisé:</span>
            <span class="info-value">{{ $formatMontant($client->credit) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Plafond crédit:</span>
            <span class="info-value">{{ $formatMontant($client->plafond_credit) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Export:</span>
            <span class="info-value">
                <span class="badge {{ $client->categorie === 'export' ? 'badge-info' : 'badge-success' }}">
                    {{ $client->categorie === 'export' ? '🌍 Export (Exonéré)' : 'Local' }}
                </span>
            </span>
        </div>
    </div>

    <!-- Adresse -->
    <div class="section">
        <div class="section-title">📍 Adresse</div>
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Adresse:</span>
            <span class="info-value" style="text-align: justify;">{{ $client->adresse }}</span>
        </div>
        @if($client->ville)
        <div class="info-row">
            <span class="info-label">Ville:</span>
            <span class="info-value">{{ $client->ville->nom }}{{ $client->ville->pays ? ' (' . $client->ville->pays . ')' : '' }}</span>
        </div>
        @endif
        @if($client->bp)
        <div class="info-row">
            <span class="info-label">BP:</span>
            <span class="info-value">{{ $client->bp }}</span>
        </div>
        @endif
        @if($client->lieu_de_livraison)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Lieu de livraison:</span>
            <span class="info-value" style="text-align: justify;">{{ $client->lieu_de_livraison }}</span>
        </div>
        @endif
    </div>

    <!-- Autres informations -->
    @if($client->commercial || $client->transporteur || $client->mode_livraison || $client->compte_collectif || $client->info_libre_facture || $client->nui || $client->code_client || $client->siret || $client->rcc)
    <div class="section">
        <div class="section-title">📝 Autres Informations</div>
        @if($client->nui)
        <div class="info-row">
            <span class="info-label">NUI:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace;">{{ $client->nui }}</span>
        </div>
        @endif
        @if($client->code_client)
        <div class="info-row">
            <span class="info-label">Code client:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace;">{{ $client->code_client }}</span>
        </div>
        @endif
        @if($client->siret)
        <div class="info-row">
            <span class="info-label">SIRET:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace;">{{ $client->siret }}</span>
        </div>
        @endif
        @if($client->rcc)
        <div class="info-row">
            <span class="info-label">RCC:</span>
            <span class="info-value">{{ $client->rcc }}</span>
        </div>
        @endif
        @if($client->commercial)
        <div class="info-row">
            <span class="info-label">Commercial assigné:</span>
            <span class="info-value">{{ $client->commercial }}</span>
        </div>
        @endif
        @if($client->transporteur)
        <div class="info-row">
            <span class="info-label">Transporteur:</span>
            <span class="info-value">{{ $client->transporteur }}</span>
        </div>
        @endif
        @if($client->mode_livraison)
        <div class="info-row">
            <span class="info-label">Mode de livraison:</span>
            <span class="info-value">{{ $client->mode_livraison }}</span>
        </div>
        @endif
        @if($client->compte_collectif)
        <div class="info-row">
            <span class="info-label">Compte collectif:</span>
            <span class="info-value" style="font-family: 'Courier New', monospace;">
                {{ $client->compte_collectif }}{{ $client->compte_collectif_libelle ? ' — ' . $client->compte_collectif_libelle : '' }}
            </span>
        </div>
        @endif
        @if($client->info_libre_facture)
        <div class="info-row" style="flex-direction: column; align-items: flex-start;">
            <span class="info-label" style="margin-bottom: 3px;">Info libre facture:</span>
            <span class="info-value" style="text-align: justify;">{{ $client->info_libre_facture }}</span>
        </div>
        @endif
    </div>
    @endif

    <!-- Traçabilité -->
    <div class="section">
        <div class="section-title">🔄 Traçabilité</div>
        <div class="info-row">
            <span class="info-label">Créé le:</span>
            <span class="info-value">{{ $formatDate($client->created_at) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Modifié le:</span>
            <span class="info-value">{{ $formatDate($client->updated_at) }}</span>
        </div>
        @if($client->createdBy)
        <div class="info-row">
            <span class="info-label">Créé par:</span>
            <span class="info-value">{{ $client->createdBy->name }}</span>
        </div>
        @endif
        @if($client->updatedBy)
        <div class="info-row">
            <span class="info-label">Modifié par:</span>
            <span class="info-value">{{ $client->updatedBy->name }}</span>
        </div>
        @endif
    </div>
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
