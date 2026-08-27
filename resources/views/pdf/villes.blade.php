<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Villes - ExcelTax Safe X-I</title>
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
        'document_title' => 'LISTE DES VILLES',
        'document_code' => $code_document ?? 'EXPORT-VILLES-' . date('Ymd'),
        'entreprise' => $entreprise
    ])
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 8%;">Code</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 25%;">Nom</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 20%;">Pays</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 15%; text-align: center;">Zone Livraison</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 20%;">Transporteur</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 12%; text-align: center;">Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($villes as $ville)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $ville->code ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;"><strong>{{ $ville->nom ?? 'N/A' }}</strong></td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $ville->pays ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: center;">
                        @if($ville->zone_livraison)
                            <span style="padding: 2px 4px; border-radius: 3px; font-size: 6px; font-weight: bold; background: #dcfce7; color: #16a34a;">Oui</span>
                        @else
                            <span style="padding: 2px 4px; border-radius: 3px; font-size: 6px; font-weight: bold; background: #fee2e2; color: #dc2626;">Non</span>
                        @endif
                    </td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ \Illuminate\Support\Str::limit($ville->transporteur_principal ?? '-', 25) }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: center;">
                        @if($ville->actif)
                            <span style="padding: 2px 4px; border-radius: 3px; font-size: 6px; font-weight: bold; background: #dcfce7; color: #16a34a;">Actif</span>
                        @else
                            <span style="padding: 2px 4px; border-radius: 3px; font-size: 6px; font-weight: bold; background: #fee2e2; color: #dc2626;">Inactif</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucune ville trouvée</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($villes) && $villes->count() > 0)
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $villes->count() }} ville(s)</strong></p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

