{{-- Partial réutilisable pour les informations de facture --}}
<div class="info-column">
    <div class="info-column-title">Informations facture</div>
    <div class="info-list">
        <div class="info-row">
            <div class="info-row-key">Numéro</div>
            <div class="info-row-value">{{ $facture->code_facture }}</div>
        </div>
        <div class="info-row">
            <div class="info-row-key">Date</div>
            <div class="info-row-value">{{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-row-key">Échéance</div>
            <div class="info-row-value">{{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : 'N/A' }}</div>
        </div>
        @if($facture->agence)
            <div class="info-row">
                <div class="info-row-key">Agence</div>
                <div class="info-row-value">{{ $facture->agence->libelle ?? 'N/A' }}</div>
            </div>
        @endif
    </div>
</div>

