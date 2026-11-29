{{-- Partial réutilisable pour les informations client --}}
@php
    $client = $facture->client ?? null;
    $acheteur = $facture->acheteur ?? null;
@endphp

<div class="info-column">
    <div class="info-column-title">Client</div>
    <div class="info-list">
        <div class="info-row">
            <div class="info-row-key">Client</div>
            <div class="info-row-value">{{ $client->nom ?? $acheteur ?? 'N/A' }}</div>
        </div>
        @if($client && ($client->nui || $client->num_contribuable))
            <div class="info-row">
                <div class="info-row-key">NUI</div>
                <div class="info-row-value">{{ $client->nui ?? $client->num_contribuable }}</div>
            </div>
        @endif
        @if($client && $client->rcc)
            <div class="info-row">
                <div class="info-row-key">RCC</div>
                <div class="info-row-value">{{ $client->rcc }}</div>
            </div>
        @endif
        @if($client && $client->adresse)
            <div class="info-row">
                <div class="info-row-key">Adresse</div>
                <div class="info-row-value">{{ $client->adresse }}</div>
            </div>
        @endif
        @if($client && $client->telephone)
            <div class="info-row">
                <div class="info-row-key">Téléphone</div>
                <div class="info-row-value">{{ $client->telephone }}</div>
            </div>
        @endif
        @if($client && $client->email)
            <div class="info-row">
                <div class="info-row-key">Email</div>
                <div class="info-row-value">{{ $client->email }}</div>
            </div>
        @endif
        @php
            // Récupérer l'adresse et le contact de livraison depuis la table livraisons via le bordereau source
            $adresseLivraison = null;
            $contactLivraison = null;
            if ($facture->source_bordereau_id && $facture->bordereauSource) {
                $livraison = $facture->bordereauSource->livraisons->first();
                if ($livraison) {
                    $adresseLivraison = $livraison->adresse_livraison ?? null;
                    $contactLivraison = $livraison->contact_livraison ?? null;
                }
            }
        @endphp
        @if($adresseLivraison)
            <div class="info-row">
                <div class="info-row-key">Lieu de livraison</div>
                <div class="info-row-value">{{ $adresseLivraison }}</div>
            </div>
        @endif
        @if($contactLivraison)
            <div class="info-row">
                <div class="info-row-key">Contact livraison</div>
                <div class="info-row-value">{{ $contactLivraison }}</div>
            </div>
        @endif
    </div>
</div>

