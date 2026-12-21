<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $depreciation['numero'] }} - Dépréciation du stock - ExcelTax Safe X-I</title>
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

    $estReprise = $depreciation['nature'] === 'reprise';
    $titre = $estReprise ? 'REPRISE DE DÉPRÉCIATION' : 'CONSTAT DE DÉPRÉCIATION';
    $libelleStatut = match ($depreciation['statut']) {
        'validee' => 'Validé',
        'annulee' => 'Annulé',
        default => 'Brouillon',
    };
@endphp

@include("pdf.partials.headers.{$modeleHeader}", [
    'document_title' => $titre,
    'document_code' => $depreciation['numero'],
    'entreprise' => $entreprise,
])

<div style="margin: 5px;">
    <div style="display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px; font-size: 8px;">
        <div><strong>N° :</strong> {{ $depreciation['numero'] }}</div>
        <div><strong>Date du constat :</strong> {{ \Illuminate\Support\Carbon::parse($depreciation['date_constat'])->format('d/m/Y') }}</div>
        <div><strong>Agence :</strong> {{ $depreciation['entrepot']['libelle'] ?? '—' }}</div>
        <div><strong>Type :</strong> {{ $depreciation['type']['libelle'] ?? '—' }}</div>
        <div><strong>Statut :</strong> {{ $libelleStatut }}</div>
    </div>

    @if (! empty($depreciation['observation']))
        <div style="margin-bottom: 6px; padding: 5px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 8px;">
            <strong>Observation :</strong> {{ $depreciation['observation'] }}
        </div>
    @endif

    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
        <thead>
            <tr style="background-color: #4f46e5; color: white;">
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; width: 9%;">Code</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; width: 24%;">Article</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; width: 8%;">Qté</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; width: 8%;">Unité</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; width: 10%;">CMUP</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; width: 11%;">Valeur brute</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; width: 7%;">Taux</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; width: 11%;">Dépréciation</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: right; width: 11%;">Valeur nette</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 7px; width: 12%;">Observation</th>
            </tr>
        </thead>
        <tbody>
            @forelse($depreciation['lignes'] as $ligne)
                <tr style="{{ $loop->iteration % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 4px; border: 1px solid #000; font-family: 'Courier New', monospace; font-weight: bold; font-size: 7px;">{{ $ligne['article']['code'] ?? '—' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $ligne['article']['nom'] ?? '—' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format((float) $ligne['quantite'], 2, ',', ' ') }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $ligne['unite'] ?? '—' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format((float) $ligne['cmup_unitaire'], 0, ',', ' ') }} FCFA</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format((float) $ligne['valeur_brute'], 0, ',', ' ') }} FCFA</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ $ligne['taux'] !== null ? number_format((float) $ligne['taux'], 2, ',', ' ').' %' : '—' }}</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right; color: #b91c1c; font-weight: bold;">{{ number_format((float) $ligne['montant_depreciation'], 0, ',', ' ') }} FCFA</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px; text-align: right;">{{ number_format((float) $ligne['valeur_nette'], 0, ',', ' ') }} FCFA</td>
                    <td style="padding: 4px; border: 1px solid #000; font-size: 7px;">{{ $ligne['observation'] ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucune ligne de dépréciation</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #eef2ff; font-weight: bold;">
                <td colspan="2" style="padding: 5px; border: 1px solid #000; font-size: 8px;">TOTAL</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) $depreciation['quantite_totale'], 2, ',', ' ') }}</td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) $depreciation['total_valeur_brute'], 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right; color: #b91c1c;">{{ number_format((float) $depreciation['total_depreciation'], 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: right;">{{ number_format((float) $depreciation['total_valeur_nette'], 0, ',', ' ') }} FCFA</td>
                <td style="padding: 5px; border: 1px solid #000;"></td>
            </tr>
        </tfoot>
    </table>

    <div style="margin-top: 10px; display: flex; justify-content: space-between; font-size: 8px;">
        <div style="width: 30%; border-top: 1px solid #94a3b8; padding-top: 4px;">Établi par : {{ $depreciation['createur']['name'] ?? '—' }}</div>
        <div style="width: 30%; border-top: 1px solid #94a3b8; padding-top: 4px;">Validé par : {{ $depreciation['valideur']['name'] ?? '—' }}</div>
        <div style="width: 30%; border-top: 1px solid #94a3b8; padding-top: 4px;">Date de validation : {{ $depreciation['date_validation'] ? \Illuminate\Support\Carbon::parse($depreciation['date_validation'])->format('d/m/Y H:i') : '—' }}</div>
    </div>

    @if ($estReprise && ! empty($depreciation['origine']))
        <div style="margin-top: 8px; padding: 5px; border: 1px solid #fcd34d; background: #fffbeb; font-size: 8px;">
            <strong>Reprise liée au constat :</strong> {{ $depreciation['origine']['numero'] }}
        </div>
    @endif
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
