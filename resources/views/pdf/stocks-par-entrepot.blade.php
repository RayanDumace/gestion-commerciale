<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Stocks par Entrepôt - ExcelTax Safe X-I</title>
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'STOCKS PAR ENTREPÔT', 'document_code' => $code_document ?? 'EXPORT-STOCKS-ENT-' . date('Ymd'), 'entreprise' => $entreprise])
    
    {{-- Section des filtres appliqués --}}
    @if(isset($filters) && (isset($filters['entrepot_id']) || isset($filters['categorie_id']) || isset($filters['statut_stock']) || isset($filters['search']) || isset($filters['date_reference'])))
    <div style="margin: 5px 5px 10px 5px; padding: 8px; background-color: #f0f9ff; border: 1px solid #2563eb; border-radius: 4px;">
        <div style="font-size: 7px; font-weight: bold; color: #2563eb; margin-bottom: 5px;">FILTRES APPLIQUÉS :</div>
        <div style="font-size: 7px; color: #1f2937; line-height: 1.6;">
            @if(isset($filters['date_reference']) && $filters['date_reference'])
                <div><strong>📅 Date de référence :</strong> {{ \Carbon\Carbon::parse($filters['date_reference'])->format('d/m/Y') }} <span style="color: #6b7280;">(Stock historique)</span></div>
            @else
                <div><strong>📅 Date de référence :</strong> <span style="color: #6b7280;">Stock actuel</span></div>
            @endif
            @if(isset($filters['entrepot_id']) && $filters['entrepot_id'])
                <div><strong>🏢 Entrepôt :</strong> {{ $filters['entrepot_nom'] ?? 'Sélectionné' }}</div>
            @else
                <div><strong>🏢 Entrepôt :</strong> <span style="color: #6b7280;">Tous les entrepôts</span></div>
            @endif
            @if(isset($filters['categorie_id']) && $filters['categorie_id'])
                <div><strong>📂 Catégorie :</strong> {{ $filters['categorie_nom'] ?? 'Sélectionnée' }}</div>
            @else
                <div><strong>📂 Catégorie :</strong> <span style="color: #6b7280;">Toutes les catégories</span></div>
            @endif
            @if(isset($filters['statut_stock']) && $filters['statut_stock'])
                <div><strong>⚡ Statut :</strong> 
                    @if($filters['statut_stock'] === 'normal')
                        Stock Normal
                    @elseif($filters['statut_stock'] === 'alerte')
                        En Alerte
                    @elseif($filters['statut_stock'] === 'rupture')
                        En Rupture
                    @else
                        {{ $filters['statut_stock'] }}
                    @endif
                </div>
            @else
                <div><strong>⚡ Statut :</strong> <span style="color: #6b7280;">Tous les statuts</span></div>
            @endif
            @if(isset($filters['search']) && $filters['search'])
                <div><strong>🔍 Recherche :</strong> "{{ $filters['search'] }}"</div>
            @endif
        </div>
    </div>
    @endif
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Code</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 35%;">Article</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 12%;">Stock</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 20%;">Entrepôt</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 15%;">Valeur</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stocks as $stock)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $stock->article->code ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 8px;"><strong>{{ $stock->article->nom ?? 'N/A' }}</strong></td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold;">
                        @php
                            $stockPieces = floor($stock->stock_actuel);
                        @endphp
                        {{ \App\Support\DocumentUnitFormatter::quantiteDeStock($stock, (float) $stockPieces) }}
                    </td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $stock->entrepot->libelle ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format(($stock->stock_actuel * ($stock->article->prix_achat ?? 0)), 0, ',', ' ') }}</td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun stock trouvé</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($stocks) && $stocks->count() > 0)
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $stocks->count() }} lignes de stock</strong></p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
