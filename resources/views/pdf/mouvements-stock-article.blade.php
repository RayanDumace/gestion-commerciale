<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mouvements Stock Article - ExcelTax Safe X-I</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .article-header { background: #f9fafb; padding: 5px; margin: 8px 0; border-left: 3px solid #2563eb; border: 1px solid #000; }
        .article-header h3 { font-size: 8px; color: #2563eb; margin-bottom: 4px; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'MOUVEMENTS STOCK ARTICLE', 'document_code' => $code_document ?? 'EXPORT-MVT-ART-' . date('Ymd'), 'entreprise' => $entreprise])
    
    @if(isset($article))
    <div class="article-header">
        <h3>{{ $article->nom }}</h3>
        <p style="font-size: 8px;"><strong>Code:</strong> {{ $article->code }} | <strong>Stock:</strong> {{ \App\Support\NumberDisplay::format($article->stock_actuel ?? 0, 2, ',', ' ') }} {{ $article->unite ?? 'pce' }}</p>
    </div>
    @endif
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Date</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Type</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 12%;">Qté</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 12%;">Stock après</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 22%;">Entrepôt</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 22%;">Référence</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">User</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mouvements as $mvt)
                <tr style="{{ $mvt->type === 'entree' ? 'background-color: #d1fae5;' : 'background-color: #fee2e2;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $mvt->date_mouvement ? $mvt->date_mouvement->format('d/m/Y') : 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold;">{{ $mvt->type === 'entree' ? '▲ E' : '▼ S' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; font-weight: bold;">{{ \App\Support\DocumentUnitFormatter::formaterNombre((float) ($mvt->quantite)) }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ \App\Support\NumberDisplay::format($mvt->stock_apres ?? 0, 2, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $mvt->entrepot->nom ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 6px;">{{ $mvt->reference ?? '-' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 6px;">{{ $mvt->user->name ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun mouvement</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
