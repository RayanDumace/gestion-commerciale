<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Sorties de Stock - ExcelTax Safe X-I</title>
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

    @include("pdf.partials.headers.{$modeleHeader}", [
        'document_title' => 'SORTIES DE STOCK', 
        'document_code' => isset($code_document) ? $code_document : 'EXPORT-SORTIES-' . date('Ymd'),
        'document' => null,
        'entreprise' => $entreprise ?? null
    ])
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #ef4444; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Date</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 35%;">Article</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: right; width: 15%;">Quantité</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 20%;">Entrepôt</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Motif</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Référence</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalLignes = 0;
                @endphp
                @forelse($sorties as $sortie)
                    @if($sortie->lignes && $sortie->lignes->count() > 0)
                        @foreach($sortie->lignes as $ligne)
                            @php $totalLignes++; @endphp
                            @php
                                $quantite = floatval($ligne->quantite ?? 0);
                                $multiplicateur = 24; // Multiplicateur par défaut (24 pièces = 1 pack)
                                $quantitePacks = $quantite > 0 ? ($quantite / $multiplicateur) : 0;
                            @endphp
                            <tr style="background-color: #fee2e2;">
                                <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $sortie->date_sortie ? (is_string($sortie->date_sortie) ? \Carbon\Carbon::parse($sortie->date_sortie)->format('d/m/Y') : $sortie->date_sortie->format('d/m/Y')) : 'N/A' }}</td>
                                <td style="padding: 5px; border: 1px solid #000; font-size: 8px;"><strong>{{ $ligne->article ? ($ligne->article->nom ?? 'N/A') : 'N/A' }}</strong></td>
                                <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">
                                    <div style="font-weight: bold;">{{ number_format($quantite, 0, ',', ' ') }} pcs</div>
                                    @if($quantitePacks > 0)
                                        <div style="font-size: 6px; color: #6b7280; margin-top: 2px;">({{ number_format($quantitePacks, 2, ',', ' ') }} pack)</div>
                                    @endif
                                </td>
                                <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $sortie->entrepot ? ($sortie->entrepot->libelle ?? $sortie->entrepot->nom ?? 'N/A') : 'N/A' }}</td>
                                <td style="padding: 5px; border: 1px solid #000; font-size: 6px;">{{ $sortie->motif ?? '-' }}</td>
                                <td style="padding: 5px; border: 1px solid #000; font-size: 6px;">{{ $sortie->numero ?? '-' }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr style="background-color: #fee2e2;">
                            <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $sortie->date_sortie ? (is_string($sortie->date_sortie) ? \Carbon\Carbon::parse($sortie->date_sortie)->format('d/m/Y') : $sortie->date_sortie->format('d/m/Y')) : 'N/A' }}</td>
                            <td style="padding: 5px; border: 1px solid #000; font-size: 8px;"><strong>N/A</strong></td>
                            <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">
                                <div style="font-weight: bold;">0 pcs</div>
                            </td>
                            <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $sortie->entrepot ? ($sortie->entrepot->libelle ?? $sortie->entrepot->nom ?? 'N/A') : 'N/A' }}</td>
                            <td style="padding: 5px; border: 1px solid #000; font-size: 6px;">{{ $sortie->motif ?? '-' }}</td>
                            <td style="padding: 5px; border: 1px solid #000; font-size: 6px;">{{ $sortie->numero ?? '-' }}</td>
                        </tr>
                        @php $totalLignes++; @endphp
                    @endif
                @empty
                <tr><td colspan="6" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucune sortie trouvée</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($totalLignes) && $totalLignes > 0)
    <div style="margin: 5px; text-align: center; padding: 5px; color: #ef4444; font-size: 8px; background: #fee2e2; border-radius: 3px; border-left: 2px solid #ef4444;">
        <p><strong>Total : {{ $totalLignes }} sorties</strong></p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

