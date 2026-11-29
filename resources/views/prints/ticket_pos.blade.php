@php
    $document = $document ?? $facture ?? null;
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $format = $format ?? null;
    $paperWidth = $paper_width ?? ($format ? (int) $format->paper_width_mm : 80);
    $fontSize = $format ? (int) $format->font_size : 9;
    $lignes = $document->lignes ?? $document->lignesFacture ?? [];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ticket - {{ $document->code_facture ?? 'N°' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }
        body {
            font-family: monospace;
            font-size: {{ $fontSize }}px;
            margin: 0;
            padding: 0;
            color: #000;
            line-height: 1.3;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .ticket-inner {
            margin-left: 6px;
            margin-right: 6px;
            max-width: 100%;
            min-width: 0;
        }
        .ticket-header { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 6px; margin-bottom: 6px; word-wrap: break-word; overflow-wrap: break-word; }
        .ticket-header .name { font-weight: bold; font-size: {{ $fontSize + 1 }}px; margin-bottom: 2px; }
        .ticket-header .info { font-size: {{ $fontSize - 1 }}px; }
        .ticket-meta { font-size: {{ $fontSize - 1 }}px; margin-bottom: 6px; border-bottom: 1px dashed #000; padding-bottom: 4px; }
        .products { width: 100%; table-layout: fixed; border-collapse: collapse; margin: 6px 0; font-size: {{ $fontSize }}px; }
        .products th, .products td { padding: 2px 2px; border-bottom: 1px dotted #333; word-wrap: break-word; overflow-wrap: break-word; word-break: break-word; }
        .products .col-name { width: 48%; }
        .products .col-qty { width: 14%; text-align: right; }
        .products .col-price { width: 18%; text-align: right; }
        .products .col-total { width: 20%; text-align: right; }
        .totals { margin-top: 6px; border-top: 2px solid #000; padding-top: 4px; font-size: {{ $fontSize }}px; }
        .totals .row { display: flex; justify-content: space-between; margin: 2px 0; }
        .totals .row.total-ttc { font-weight: bold; font-size: {{ $fontSize + 1 }}px; margin-top: 4px; }
        .ticket-footer { text-align: center; margin-top: 8px; padding-top: 6px; border-top: 1px dashed #000; font-size: {{ $fontSize - 1 }}px; }
    </style>
</head>
<body>
    <div class="ticket-inner">
    <div class="ticket-header">
        @if($entreprise && $entreprise->nom)
            <div class="name">{{ $entreprise->nom }}</div>
            @if($entreprise->adresse)<div class="info">{{ $entreprise->adresse }}</div>@endif
            @if($entreprise->tel_1)<div class="info">{{ $entreprise->tel_1 }}</div>@endif
        @endif
    </div>
    <div class="ticket-meta">
        <div>Date: {{ isset($document->date_facture) ? \Carbon\Carbon::parse($document->date_facture)->format('d/m/Y H:i') : (isset($document->date) ? \Carbon\Carbon::parse($document->date)->format('d/m/Y H:i') : date('d/m/Y H:i')) }}</div>
        <div>Ticket N°: {{ $document->code_facture ?? $document->code ?? '—' }}</div>
        @if(!empty($document->vendeur))<div>Caissier: {{ is_object($document->vendeur) ? ($document->vendeur->nom_complet ?? $document->vendeur->nom ?? $document->vendeur->name ?? '') : $document->vendeur }}</div>@endif
    </div>

    <table class="products">
        <thead>
            <tr>
                <th class="col-name">Article</th>
                <th class="col-qty">Qté</th>
                <th class="col-price">Prix</th>
                <th class="col-total">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lignes as $ligne)
            @php
                $nom = $ligne->nom ?? $ligne->article->nom ?? 'Article';
                $qty = $ligne->quantite ?? 0;
                $prix = $ligne->prix_vente_ht ?? $ligne->prix_unitaire ?? 0;
                $totalLigne = $ligne->total_ligne_ttc ?? $ligne->total_ttc ?? ($qty * $prix);
            @endphp
            <tr>
                <td class="col-name">{{ $nom }}</td>
                <td class="col-qty">{{ number_format($qty, 0, ',', ' ') }}</td>
                <td class="col-price">{{ number_format($prix, 0, ',', ' ') }}</td>
                <td class="col-total">{{ number_format($totalLigne, 0, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        @php
            $montantHt = $document->montant_ht ?? $document->total_ht ?? 0;
            $montantTva = $document->montant_tva ?? 0;
            $tauxRemise = (float) ($document->remise ?? 0);
            $remiseConfig = $document->remiseSelectionnee;
            $typeRemise = $remiseConfig->type_remise ?? 'pourcentage';
            $baseRemise = $document->lignes->sum(fn ($ligne) => (float) ($ligne->montant_ttc ?? $ligne->total_ligne_ttc ?? 0));
            $montantRemise = $typeRemise === 'montant_fixe'
                ? (float) ($remiseConfig->taux_remise ?? 0)
                : $baseRemise * ($tauxRemise / 100);
            $totalTtc = $document->montant_ttc ?? $document->total_ttc ?? 0;
        @endphp
        <div class="row">Sous-total: <span>{{ number_format($montantHt + $montantTva, 0, ',', ' ') }} F</span></div>
        @if($montantRemise > 0)
            <div class="row">
                {{ $typeRemise === 'montant_fixe' ? 'Remise fixe' : 'Remise (' . \App\Support\NumberDisplay::format($tauxRemise, 2, ',', ' ') . '%)' }}:
                <span>- {{ number_format($montantRemise, 0, ',', ' ') }} F</span>
            </div>
        @endif
        <div class="row">TVA: <span>{{ number_format($montantTva, 0, ',', ' ') }} F</span></div>
        <div class="row total-ttc">TOTAL TTC: <span>{{ number_format($totalTtc, 0, ',', ' ') }} F</span></div>
    </div>

    @if(filled($document->commentaire))
    <div style="margin-top: 6px; padding-top: 5px; border-top: 1px dashed #000; white-space: pre-line;">
        <strong>Commentaire :</strong><br>{{ $document->commentaire }}
    </div>
    @endif

    <div class="ticket-footer">
        Merci pour votre visite
    </div>
    </div>
    {{-- ESC/POS: coupe partielle \x1D\x56\x00 ; coupe complète \x1D\x56\x01 --}}
</body>
</html>
