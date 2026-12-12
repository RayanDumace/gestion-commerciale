{{-- Partial réutilisable pour le tableau des articles --}}
@php $index = 1; @endphp

<div class="section-title">Détail des articles</div>

<table class="table">
    <thead>
    <tr>
        <th class="text-center" style="width: 5%;">#</th>
        <th style="width: 50%;">Article</th>
        <th class="text-center" style="width: 15%;">Quantité</th>
        <th class="text-right" style="width: 15%;">Prix unitaire</th>
        <th class="text-right" style="width: 15%;">Total</th>
    </tr>
    </thead>
    <tbody>
    @foreach(($facture->lignes ?? []) as $ligne)
        @php
            $quantite = $ligne->quantite ?? 0;
            $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
            $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
            $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
            $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
            $montantLigne = (float) ($ligne->montant_ttc ?? $ligne->total_ligne_ttc ?? 0);
            if ($montantLigne <= 0) {
                $montantLigne = (float) $quantite * (float) ($ligne->prix_vente_ht ?? 0);
            }
            $prixUnitaire = $quantite > 0 ? $montantLigne / $quantite : (float) ($ligne->prix_vente_ht ?? 0);
        @endphp
        <tr>
            <td class="text-center">{{ $index++ }}</td>
            <td>
                <strong>{{ $ligne->nom ?? $ligne->article->nom ?? 'Article' }}</strong>
                @if($ligne->description)
                    <br><span style="font-size: 8px; color: #6b7280;">{{ $ligne->description }}</span>
                @endif
            </td>
            <td class="text-center">
                <div>
                    <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                    <span style="font-size: 9px; color: #64748b;">
                        {{ $uniteAffichage }}
                    </span>
                </div>
                @if($quantitePieces)
                    <div style="font-size: 8px; color: #94a3b8; margin-top: 2px;">
                        {{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}
                    </div>
                @endif
            </td>
            <td class="text-right">{{ number_format($prixUnitaire, 0, ',', ' ') }} FCFA</td>
            <td class="text-right">{{ number_format($montantLigne, 0, ',', ' ') }} FCFA</td>
        </tr>
    @endforeach
    </tbody>
</table>

