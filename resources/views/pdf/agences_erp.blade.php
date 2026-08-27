<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Agences - ExcelTax Safe X-I</title>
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'LISTE DES AGENCES', 'document_code' => $code_document ?? 'EXPORT-AGENCES-' . date('Ymd'), 'entreprise' => $entreprise])
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 30%;">Nom</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 18%;">Ville</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 18%;">Téléphone</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 28%;">Adresse</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: center; width: 6%;">Actif</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agences as $agence)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-size: 8px;"><strong>{{ $agence->libelle ?? $agence->nom ?? 'N/A' }}</strong></td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $agence->ville ?? ($agence->ville?->nom ?? 'N/A') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $agence->tel_1 ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $agence->adresse_complete ?? $agence->localisation ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: center;">{{ $agence->statut === 'active' ? 'Oui' : 'Non' }}</td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucune agence trouvée</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($agences) && $agences->count() > 0)
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $agences->count() }} agences</strong></p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
