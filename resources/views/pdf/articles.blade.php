<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Articles - ExcelTax Safe X-I</title>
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'LISTE DES ARTICLES', 'document_code' => $code_document ?? 'EXPORT-ARTICLES-' . date('Ymd'), 'entreprise' => $entreprise])
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 8%;">Code</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 20%;">Désignation</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 12%;">Catégorie</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 12%;">Grossiste</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 12%;">Relationnel</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 12%;">Passager</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 12%;">Supermarché</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 12%;">Caviste</th>
                </tr>
            </thead>
            <tbody>
                @forelse($articles as $article)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $article->code ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;"><strong>{{ $article->nom ?? 'N/A' }}</strong></td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $article->categorie->libelle ?? $article->categorie->nom ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($article->prix_grossiste ?? 0, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($article->prix_relationnel ?? 0, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($article->prix_passager ?? 0, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($article->prix_supermarche ?? 0, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($article->prix_caviste ?? 0, 0, ',', ' ') }}</td>
                </tr>
                @empty
                <tr><td colspan="8" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun article trouvé</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($articles) && $articles->count() > 0)
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $articles->count() }} articles</strong></p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
