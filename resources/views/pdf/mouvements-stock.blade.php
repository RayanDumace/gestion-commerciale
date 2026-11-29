<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mouvements de Stock - ExcelTax Safe X-I</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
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
@endphp

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'MOUVEMENTS DE STOCK', 'document_code' => $code_document ?? 'EXPORT-MVT-STOCK-' . date('Ymd'), 'entreprise' => $entreprise])
    
    @if(isset($filtres) && (count(array_filter($filtres)) > 0))
    <div style="margin: 3px 3px 4px 3px; padding: 2px; background-color: #eff6ff; border: 1px solid #3b82f6; border-radius: 3px;">
        <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom: 3px;">🔍 CRITÈRES DE FILTRAGE APPLIQUÉS :</div>
        <div style="font-size: 7px; color: #1e3a8a; line-height: 1.2;">
            @if(!empty($filtres['type']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Type :</strong> {{ $filtres['type'] === 'entree' ? 'Entrée' : 'Sortie' }}</span>
            @endif
            @if(!empty($filtres['article_nom']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Article :</strong> {{ $filtres['article_nom'] }}</span>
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
            @if(!empty($filtres['numero_bon']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>N° Bon :</strong> {{ $filtres['numero_bon'] }}</span>
            @endif
            @if(!empty($filtres['qte_min']) || !empty($filtres['qte_max']))
                <span style="display: inline-block; margin-right: 8px;">• <strong>Quantité :</strong> 
                    @if(!empty($filtres['qte_min']) && !empty($filtres['qte_max']))
                        de {{ $filtres['qte_min'] }} à {{ $filtres['qte_max'] }}
                    @elseif(!empty($filtres['qte_min']))
                        ≥ {{ $filtres['qte_min'] }}
                    @else
                        ≤ {{ $filtres['qte_max'] }}
                    @endif
                </span>
            @endif
        </div>
    </div>
    @endif
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Date</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 6%;">Type</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 24%;">Article</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 12%;">Quantité</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 18%;">Entrepôt</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 15%;">N° Bon</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 15%;">Solde</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $solde = 0;
                @endphp
                @forelse($mouvements as $mouvement)
                    @php
                        // Calculer le solde cumulé
                        if ($mouvement['type'] === 'entree') {
                            $solde += $mouvement['quantite'];
                        } else {
                            $solde -= $mouvement['quantite'];
                        }
                    @endphp
                <tr style="{{ $mouvement['type'] === 'entree' ? 'background-color: #d1fae5;' : 'background-color: #fee2e2;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ \Carbon\Carbon::parse($mouvement['date'])->format('d/m/Y') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold;">{{ $mouvement['type'] === 'entree' ? '▲ E' : '▼ S' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 8px;">{{ $mouvement['article']['nom'] ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold;">{{ \App\Support\DocumentUnitFormatter::quantiteDeStock($mouvement, (float) $mouvement['quantite']) }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $mouvement['entrepot']['libelle'] ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 6px;">{{ $mouvement['numero'] ?? '-' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold; {{ $solde >= 0 ? 'color: #059669;' : 'color: #dc2626;' }}">{{ \App\Support\DocumentUnitFormatter::quantiteDeStock($mouvement, (float) $solde) }}</td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun mouvement trouvé</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($mouvements) && $mouvements->count() > 0)
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $mouvements->count() }} mouvements</strong></p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
