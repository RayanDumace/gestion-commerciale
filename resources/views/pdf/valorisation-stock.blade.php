<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Valorisation du stock - {{ $meta['date_lisible'] }} - ExcelTax Safe X-I</title>
    @include('pdf.partials.styles')
</head>
<body>
@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleHeader = $entreprise->modele_header ?? 'classique';
    $modeleFooter = $entreprise->modele_footer ?? 'simple';
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (! in_array($modeleHeader, $headersDisponibles, true)) {
        $modeleHeader = 'classique';
    }
    if (! in_array($modeleFooter, $footersDisponibles, true)) {
        $modeleFooter = 'simple';
    }
@endphp

@include("pdf.partials.headers.{$modeleHeader}", [
    'document_title' => 'VALORISATION DU STOCK',
    'document_code' => 'VALO-'.$meta['date_arret'],
    'entreprise' => $entreprise,
])

<div style="margin: 5px;">
    <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 8px;">
        <div><strong>Date d'arrêté :</strong> {{ $meta['date_lisible'] }}</div>
        <div><strong>Agence :</strong> {{ $meta['entrepot'] ?? 'Toutes les agences' }}</div>
        <div><strong>Catégorie :</strong> {{ $meta['categorie'] ?? 'Toutes' }}</div>
        <div><strong>Article :</strong> {{ $meta['article'] ?? 'Tous' }}</div>
    </div>

    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
        <thead>
            <tr style="background-color: #4f46e5; color: white;">
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 9%;">Code</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 24%;">Article</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 12%;">Catégorie</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 8%;">Quantité</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 7%;">Unité</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 9%;">CMUP</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 10%;">Valeur CMUP</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 9%;">Dépréciation</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 9%;">Valeur nette</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 9%;">Coût standard</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 10%;">Valeur standard</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; text-align: right; width: 9%;">Écart</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; font-weight: bold; width: 10%;">Valorisation</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lignes as $ligne)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 4px; border: 1px solid #000; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $ligne['code'] }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $ligne['nom'] }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $ligne['categorie'] ?? '—' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format((float) $ligne['quantite'], 2, ',', ' ') }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $ligne['unite'] }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">
                        {{ $ligne['cmp_unitaire'] !== null ? number_format((float) $ligne['cmp_unitaire'], 0, ',', ' ').' FCFA' : '—' }}
                    </td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">
                        {{ $ligne['valeur_cmp'] !== null ? number_format((float) $ligne['valeur_cmp'], 0, ',', ' ').' FCFA' : '—' }}
                    </td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right; color: #b91c1c;">
                        {{ ($ligne['depreciation_cumulee'] ?? 0) > 0 ? number_format((float) $ligne['depreciation_cumulee'], 0, ',', ' ').' FCFA' : '—' }}
                    </td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">
                        {{ $ligne['valeur_nette'] !== null ? number_format((float) $ligne['valeur_nette'], 0, ',', ' ').' FCFA' : '—' }}
                    </td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">
                        {{ $ligne['standard_unitaire'] !== null ? number_format((float) $ligne['standard_unitaire'], 0, ',', ' ').' FCFA' : '—' }}
                    </td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">
                        {{ $ligne['valeur_standard'] !== null ? number_format((float) $ligne['valeur_standard'], 0, ',', ' ').' FCFA' : '—' }}
                    </td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right; {{ ($ligne['ecart_valeur'] ?? 0) > 0 ? 'color: green;' : (($ligne['ecart_valeur'] ?? 0) < 0 ? 'color: red;' : '') }}">
                        {{ $ligne['ecart_valeur'] !== null ? number_format((float) $ligne['ecart_valeur'], 0, ',', ' ').' FCFA' : '—' }}
                    </td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">
                        @if($ligne['cmp_unitaire'] === null)
                            Non valorisé
                        @elseif($ligne['sans_cout'])
                            Coût incomplet
                        @elseif($ligne['cout_estime'])
                            Coût estimé
                        @else
                            Complet
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun article à valoriser pour ces critères</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #eef2ff; font-weight: bold;">
                <td colspan="3" style="padding: 5px; border: 1px solid #000; font-size: 8px;">TOTAL</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) $totaux['quantite'], 2, ',', ' ') }}</td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) $totaux['valeur_cmp'], 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right; color: #b91c1c;">{{ number_format((float) ($totaux['depreciation_cumulee'] ?? 0), 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) ($totaux['valeur_nette'] ?? 0), 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) $totaux['valeur_standard'], 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) $totaux['ecart_valeur'], 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
            </tr>
        </tfoot>
    </table>

    <div style="margin: 5px; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p>
            <strong>Résumé :</strong> {{ $totaux['articles'] }} article(s) valorisé(s) |
            {{ $totaux['articles_sans_standard'] }} sans coût standard |
            {{ $totaux['articles_cout_estime'] }} avec coût estimé |
            {{ $totaux['articles_sans_cout'] }} non valorisé(s)
        </p>
        <p>Le CMUP est la moyenne mobile des mouvements validés jusqu'à la date d'arrêté (les sorties sont déduites). Les entrées sans prix reprennent le dernier coût connu.</p>
    </div>
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
