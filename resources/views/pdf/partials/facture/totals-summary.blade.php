{{-- Partial réutilisable pour le récapitulatif des totaux --}}
@php
    $tauxRemise = (float) ($facture->remise ?? 0);
    $tauxEscompte = (float) ($facture->escompte ?? 0);
    $totalTTCNet = (float) ($facture->montant_ttc ?? $facture->total_ttc ?? 0);
    $coefficientNet = (1 - ($tauxRemise / 100)) * (1 + ($tauxEscompte / 100));
    $totalTTCBrut = $coefficientNet > 0 ? $totalTTCNet / $coefficientNet : $totalTTCNet;
    $montantRemise = $totalTTCBrut * ($tauxRemise / 100);
    $montantEscompte = ($totalTTCBrut - $montantRemise) * ($tauxEscompte / 100);
@endphp
<table class="summary-table">
    <tbody>
    @if($tauxRemise > 0 || $tauxEscompte > 0)
        <tr>
            <td class="summary-label">Total TTC brut</td>
            <td class="summary-value">{{ number_format($totalTTCBrut, 0, ',', ' ') }} FCFA</td>
        </tr>
    @endif
    @if($tauxRemise > 0)
        <tr>
            <td class="summary-label">Remise (-{{ \App\Support\NumberDisplay::format($tauxRemise, 2, ',', ' ') }}%)</td>
            <td class="summary-value">- {{ number_format($montantRemise, 0, ',', ' ') }} FCFA</td>
        </tr>
    @endif
    @if($tauxEscompte > 0)
        <tr>
            <td class="summary-label">Escompte (+{{ \App\Support\NumberDisplay::format($tauxEscompte, 2, ',', ' ') }}%)</td>
            <td class="summary-value">+ {{ number_format($montantEscompte, 0, ',', ' ') }} FCFA</td>
        </tr>
    @endif
    <tr>
        <td class="summary-label">Montant HT net</td>
        <td class="summary-value">{{ number_format($facture->montant_ht ?? $facture->total_ht ?? 0, 0, ',', ' ') }} FCFA</td>
    </tr>
    <tr>
        <td class="summary-label">TVA</td>
        <td class="summary-value">{{ number_format($facture->montant_tva ?? 0, 0, ',', ' ') }} FCFA</td>
    </tr>
    @if(($facture->montant_precompte ?? 0) > 0)
        <tr>
            <td class="summary-label">Précompte</td>
            <td class="summary-value">{{ number_format($facture->montant_precompte, 0, ',', ' ') }} FCFA</td>
        </tr>
    @endif
    @if(($facture->acompte ?? 0) > 0)
        <tr>
            <td class="summary-label">Acompte</td>
            <td class="summary-value">- {{ number_format($facture->acompte, 0, ',', ' ') }} FCFA</td>
        </tr>
    @endif
    <tr class="summary-total-row">
        <td class="summary-label">Montant TTC</td>
        <td class="summary-value">{{ number_format($facture->montant_ttc ?? $facture->total_ttc ?? 0, 0, ',', ' ') }} FCFA</td>
    </tr>
    <tr>
        <td class="summary-label">Montant en lettres</td>
        <td class="summary-value" style="font-size: 7px;">{{ montant_en_lettres($facture->montant_ttc ?? $facture->total_ttc ?? 0) }}</td>
    </tr>
    </tbody>
</table>

