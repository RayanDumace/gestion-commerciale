@php
    $salesFields = collect([
        ['label' => 'Référence externe', 'value' => $document->reference_externe ?? null],
        ['label' => 'Précisions client', 'value' => $document->client_detail ?? null],
        ['label' => 'Commercial', 'value' => data_get($document, 'commercial.nom_complet') ?? data_get($document, 'commercial.nom') ?? data_get($document, 'commercial_nom')],
        ['label' => 'Acheteur', 'value' => $document->acheteur ?? null],
        ['label' => 'Mode de paiement', 'value' => data_get($document, 'modePaiement.libelle') ?? (is_string(data_get($document, 'mode_paiement')) ? data_get($document, 'mode_paiement') : null)],
        ['label' => 'Date d’échéance', 'value' => isset($document->date_echeance) && $document->date_echeance ? \Carbon\Carbon::parse($document->date_echeance)->format('d/m/Y') : null],
        ['label' => 'Date de validité', 'value' => isset($document->date_validite) && $document->date_validite ? \Carbon\Carbon::parse($document->date_validite)->format('d/m/Y') : null],
        ['label' => 'Conditions de paiement', 'value' => $document->conditions_paiement ?? null],
        ['label' => 'Commentaire', 'value' => $document->commentaire ?? null],
        ['label' => 'Commentaire d’impression', 'value' => $document->commentaire_impression ?? null],
        ['label' => 'Observations', 'value' => $document->observations ?? null],
        ['label' => 'Motif', 'value' => $document->motif ?? null],
        ['label' => 'Précision du motif', 'value' => $document->motif_specifique ?? null],
        ['label' => 'Adresse de livraison', 'value' => $document->adresse_livraison ?? $document->lieu_livraison ?? null],
        ['label' => 'Transporteur', 'value' => data_get($document, 'transporteur.nom') ?? (is_string(data_get($document, 'transporteur')) ? data_get($document, 'transporteur') : data_get($document, 'transporteur_nom'))],
        ['label' => 'Véhicule', 'value' => $document->vehicule ?? $document->immatriculation ?? null],
    ])->filter(fn ($field) => filled($field['value']));

    if (!empty($document->donnees_motif) && is_array($document->donnees_motif)) {
        foreach ($document->donnees_motif as $key => $value) {
            if (filled($value)) {
                $salesFields->push([
                    'label' => ucfirst(str_replace('_', ' ', $key)),
                    'value' => is_array($value) ? implode(', ', $value) : $value,
                ]);
            }
        }
    }
@endphp

@if($salesFields->isNotEmpty())
<div class="section">
    <div class="section-title">Informations complémentaires</div>
    <table style="width: 100%; border-collapse: collapse;">
        @foreach($salesFields->chunk(2) as $row)
        <tr>
            @foreach($row as $field)
            <td style="width: 50%; padding: 4px 8px; vertical-align: top; border: 1px solid #e5e7eb;">
                <strong>{{ $field['label'] }} :</strong><br>
                {!! nl2br(e($field['value'])) !!}
            </td>
            @endforeach
            @if($row->count() === 1)
            <td style="width: 50%; border: 1px solid #e5e7eb;"></td>
            @endif
        </tr>
        @endforeach
    </table>
</div>
@endif
