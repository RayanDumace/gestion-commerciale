<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Catégories Articles - ExcelTax Safe X-I</title>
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'CATÉGORIES D\'ARTICLES', 'document_code' => $code_document ?? 'EXPORT-CAT-' . date('Ymd'), 'entreprise' => $entreprise])
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; font-size: 8px; font-weight: bold; width: 10%;">Code</th>
                    <th style="padding: 5px; font-size: 8px; font-weight: bold; width: 30%;">Nom</th>
                    <th style="padding: 5px; font-size: 8px; font-weight: bold; width: 45%;">Description</th>
                    <th style="padding: 5px; font-size: 8px; font-weight: bold; text-align: center; width: 15%;">Nb Articles</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $categorie)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $categorie->code ?? 'N/A' }}</td>
                    <td style="padding: 5px; font-size: 8px;"><strong>{{ $categorie->libelle ?? $categorie->nom ?? 'N/A' }}</strong></td>
                    <td style="padding: 5px; font-size: 7px;">{{ \Illuminate\Support\Str::limit($categorie->description ?? '-', 70) }}</td>
                    <td style="padding: 5px; font-size: 8px; text-align: center;">{{ $categorie->articles_count ?? 0 }}</td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align: center; padding: 20px;">Aucune catégorie trouvée</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($categories) && $categories->count() > 0)
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $categories->count() }} catégories</strong></p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
