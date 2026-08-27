<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Vendeurs - ExcelTax Safe X-I</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 8px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        @page { margin: 10mm 8mm 15mm 8mm; }
    </style>
</head>
<body>
    @include('pdf.partials.header', ['document_title' => 'LISTE DES VENDEURS', 'document_code' => $code_document ?? 'EXPORT-VENDEURS-' . date('Ymd')])
    
    <div style="margin: 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 8%;">Code</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 25%;">Nom</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 15%;">Téléphone</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 20%;">Email</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Poste</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Agence</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: center; width: 8%;">Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendeurs as $vendeur)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 4px; border: 1px solid #000; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $vendeur->code ?? 'N/A' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 8px;"><strong>{{ $vendeur->nom }} {{ $vendeur->prenom }}</strong></td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $vendeur->telephone ?? 'N/A' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 6px;">{{ $vendeur->email ?? 'N/A' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $vendeur->poste ?? 'N/A' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $vendeur->agence->libelle ?? 'N/A' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: center;">{{ $vendeur->actif ? 'Actif' : 'Inactif' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun vendeur trouvé</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($vendeurs) && $vendeurs->count() > 0)
    <div style="margin: 5px; text-align: center; padding: 4px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $vendeurs->count() }} vendeurs</strong></p>
    </div>
    @endif

    @include('pdf.partials.footer')
</body>
</html>
