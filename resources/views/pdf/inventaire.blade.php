<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inventaire {{ $inventaire->numero }} - ExcelTax Safe X-I</title>
    @include('pdf.partials.styles')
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
        'document_title' => 'INVENTAIRE PHYSIQUE',
        'document_code' => $inventaire->numero,
        'entreprise' => $entreprise
    ])
    
    <div style="margin: 5px;">
        <div style="margin-bottom:  3px;">
            <div style="display: flex; justify-content: space-between; margin-bottom:  3px;">
                <div>
                    <strong>Date d'inventaire:</strong> {{ \Carbon\Carbon::parse($inventaire->date_inventaire)->format('d/m/Y') }}
                </div>
                <div>
                    <strong>Entrepôt:</strong> {{ $inventaire->entrepot->libelle ?? 'Tous les entrepôts' }}
                </div>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom:  3px;">
                <div>
                    <strong>Validé par:</strong> {{ $inventaire->valideur->name ?? 'Système' }}
                </div>
                <div>
                    <strong>Date de validation:</strong> {{ $inventaire->date_validation ? \Carbon\Carbon::parse($inventaire->date_validation)->format('d/m/Y H:i') : 'N/A' }}
                </div>
            </div>
            @if($inventaire->origine === 'import')
                <div style="margin-bottom: 3px;">
                    <strong>Origine:</strong> Import{{ $inventaire->fichier_importe ? ' — '.$inventaire->fichier_importe : '' }}
                </div>
            @endif
        </div>

        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 8%;">Code</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 25%;">Article</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Entrepôt</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Stock Théorique</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Stock Réel</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Écart</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Prix Unitaire</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 10%;">Valeur Écart</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 18%;">Justification</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 7%;">Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inventaire->lignes as $ligne)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $ligne->article->code ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 8px;">{{ $ligne->article->nom ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $ligne->entrepot->libelle ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($ligne->stock_theorique, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ $ligne->stock_reel !== null ? number_format($ligne->stock_reel, 0, ',', ' ') : '-' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; {{ $ligne->ecart > 0 ? 'color: green;' : ($ligne->ecart < 0 ? 'color: red;' : '') }}">{{ number_format($ligne->ecart, 0, ',', ' ') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($ligne->prix_unitaire, 0, ',', ' ') }} FCFA</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format($ligne->valeur_ecart, 0, ',', ' ') }} FCFA</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $ligne->ecart == 0 ? '—' : ($ligne->justifie ? $ligne->justification : 'Non justifié') }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: center;">{{ $ligne->conforme ? '✅' : ($ligne->justifie ? '✔️' : '⚠️') }}</td>
                </tr>
                @empty
                <tr><td colspan="10" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucune ligne d'inventaire</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Résumé:</strong> {{ $inventaire->total_articles }} article(s) | {{ $inventaire->articles_comptes }} compté(s) | {{ $inventaire->articles_avec_ecarts }} avec écart(s) | Valeur totale: {{ number_format($inventaire->valeur_ecarts, 0, ',', ' ') }} FCFA</p>
        <p><strong>Corrections générées:</strong> {{ $inventaire->entrees_creees }} entrée(s) | {{ $inventaire->sorties_creees }} sortie(s)</p>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

