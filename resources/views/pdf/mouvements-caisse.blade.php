<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mouvements de Caisse - ExcelTax Safe X-I</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        @page { margin: 10mm 25mm 20mm 25mm; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'MOUVEMENTS DE CAISSE', 'document_code' => $code_document ?? 'EXPORT-MVT-CAISSE-' . date('Ymd'), 'entreprise' => $entreprise])
    
    @if(isset($filtres) && (count(array_filter($filtres)) > 0))
    <div style="margin: 3px 3px 4px 3px; padding: 2px; background-color: #eff6ff; border: 1px solid #3b82f6; border-radius: 3px;">
        <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom: 3px;">🔍 CRITÈRES DE FILTRAGE APPLIQUÉS :</div>
        <div style="font-size: 7px; color: #1e3a8a; line-height: 1.2;">
            @if(!empty($filtres['type_mouvement']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Type :</strong> {{ ucfirst($filtres['type_mouvement']) }}</span>
            @endif
            @if(!empty($filtres['statut']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Statut :</strong> {{ ucfirst($filtres['statut']) }}</span>
            @endif
            @if(!empty($filtres['date_debut']) || !empty($filtres['date_fin']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Période :</strong> 
                    @if(!empty($filtres['date_debut']) && !empty($filtres['date_fin']))
                        du {{ \Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y') }}
                    @elseif(!empty($filtres['date_debut']))
                        à partir du {{ \Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y') }}
                    @else
                        jusqu'au {{ \Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y') }}
                    @endif
                </span>
            @endif
            @if(!empty($filtres['recherche']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Recherche :</strong> "{{ $filtres['recherche'] }}"</span>
            @endif
            @if(!empty($filtres['montant_min']) || !empty($filtres['montant_max']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Montant :</strong> 
                    @if(!empty($filtres['montant_min']) && !empty($filtres['montant_max']))
                        de {{ number_format($filtres['montant_min'], 0, ',', ' ') }} à {{ number_format($filtres['montant_max'], 0, ',', ' ') }} FCFA
                    @elseif(!empty($filtres['montant_min']))
                        ≥ {{ number_format($filtres['montant_min'], 0, ',', ' ') }} FCFA
                    @else
                        ≤ {{ number_format($filtres['montant_max'], 0, ',', ' ') }} FCFA
                    @endif
                </span>
            @endif
        </div>
    </div>
    @endif
    
    <!-- Statistiques -->
    <div style="margin: 3px 3px 4px 3px; padding: 2px; background-color: #f0fdf4; border: 1px solid #22c55e; border-radius: 3px;">
        <div style="font-size: 8px; font-weight: bold; color: #15803d; margin-bottom: 3px;">📊 STATISTIQUES :</div>
        <div style="font-size: 7px; color: #166534; line-height: 1.2;">
            <span style="display: inline-block; margin-right: 12px;">• <strong>Total :</strong> {{ $stats['total'] ?? 0 }} mouvement(s)</span>
            <span style="display: inline-block; margin-right: 12px;">• <strong>Encaissements :</strong> {{ $stats['nombre_encaissements'] ?? 0 }} - {{ number_format($stats['encaissements'] ?? 0, 0, ',', ' ') }} FCFA</span>
            <span style="display: inline-block; margin-right: 12px;">• <strong>Décaissements :</strong> {{ $stats['nombre_decaissements'] ?? 0 }} - {{ number_format($stats['decaissements'] ?? 0, 0, ',', ' ') }} FCFA</span>
            @if(($stats['nombre_avances'] ?? 0) > 0)
                <span style="display: inline-block; margin-right: 12px;">• <strong>Avances :</strong> {{ $stats['nombre_avances'] ?? 0 }} - {{ number_format($stats['avances'] ?? 0, 0, ',', ' ') }} FCFA</span>
            @endif
            @if(($stats['nombre_transferts'] ?? 0) > 0)
                <span style="display: inline-block; margin-right: 12px;">• <strong>Transferts :</strong> {{ $stats['nombre_transferts'] ?? 0 }} - {{ number_format($stats['transferts'] ?? 0, 0, ',', ' ') }} FCFA</span>
            @endif
        </div>
    </div>
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 8%;">Date & Heure</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Référence</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Type</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Caisse</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Caissier</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Document</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 10%;">Montant</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 8%;">Statut</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 20%;">Description</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mouvements as $mouvement)
                    @php
                        $typeLabel = match($mouvement->type_mouvement) {
                            'encaissement', 'entree' => 'Encaissement',
                            'decaissement', 'sortie' => 'Décaissement',
                            'avance' => 'Avance',
                            'transfert' => 'Transfert',
                            default => ucfirst($mouvement->type_mouvement)
                        };
                        
                        $statutLabel = match($mouvement->statut) {
                            'valide' => 'Validé',
                            'en_attente' => 'En attente',
                            'rejete' => 'Rejeté',
                            'annule' => 'Annulé',
                            default => ucfirst($mouvement->statut)
                        };
                        
                        $bgColor = match($mouvement->type_mouvement) {
                            'encaissement', 'entree' => '#d1fae5',
                            'decaissement', 'sortie' => '#fee2e2',
                            'avance' => '#fef3c7',
                            'transfert' => '#e0e7ff',
                            default => '#ffffff'
                        };
                    @endphp
                <tr style="background-color: {{ $bgColor }};">
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $mouvement->date_operation->format('d/m/Y H:i') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; font-family: monospace;">{{ $mouvement->reference ?? '-' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $typeLabel }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $mouvement->caisse ? $mouvement->caisse->nom_caisse : '-' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $mouvement->caissier ? $mouvement->caissier->nom_complet : '-' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; font-family: monospace;">{{ $mouvement->document ?? '-' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold;">{{ number_format($mouvement->montant, 0, ',', ' ') }} FCFA</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">
                        @if($mouvement->statut === 'valide')
                            <span style="color: #15803d; font-weight: bold;">VALIDÉ</span>
                        @elseif($mouvement->statut === 'en_attente')
                            <span style="color: #d97706; font-weight: bold;">EN ATTENTE</span>
                        @elseif($mouvement->statut === 'rejete')
                            <span style="color: #dc2626; font-weight: bold;">REJETÉ</span>
                        @elseif($mouvement->statut === 'annule')
                            <span style="color: #6b7280; font-weight: bold;">ANNULÉ</span>
                        @else
                            <span style="color: #6b7280;">{{ strtoupper($statutLabel) }}</span>
                        @endif
                    </td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $mouvement->description ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="padding: 5px; border: 1px solid #000; text-align: center; font-size: 8px; color: #6b7280;">
                        Aucun mouvement trouvé
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background-color: #f3f4f6; font-weight: bold;">
                    <td colspan="6" style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">TOTAL :</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">
                        {{ number_format($stats['encaissements'] - $stats['decaissements'] - ($stats['avances'] ?? 0), 0, ',', ' ') }} FCFA
                    </td>
                    <td colspan="2" style="padding: 5px; border: 1px solid #000; font-size: 8px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise, 'date_generation' => $date_generation ?? now()])
</body>
</html>

