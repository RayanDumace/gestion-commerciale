@php
    $format = $format ?? null;
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $document = $document ?? $facture ?? null;
    $paperW = $format ? (int) $format->paper_width_mm : 80;
    $paperH = $format && $format->paper_height_mm ? (int) $format->paper_height_mm : 150;
    $fontSize = $format ? (int) $format->font_size : 9;
    $lignes = $document->lignes ?? $document->lignesFacture ?? [];
    $dateFacture = isset($document->date_facture)
        ? \Carbon\Carbon::parse($document->date_facture)->locale('fr')->translatedFormat('d F Y \à H:i')
        : now()->locale('fr')->translatedFormat('d F Y \à H:i');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu - {{ $document->code_facture ?? 'N°' }}</title>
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
            min-height: {{ $paperH }}mm;
            margin: 0;
            padding: 0;
            color: #000;
            line-height: 1.4;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .receipt-inner {
            margin-left: 6px;
            margin-right: 6px;
            max-width: 100%;
            min-width: 0;
        }
        .receipt-header { text-align: center; border-bottom: 1px solid #000; padding-bottom: 6px; margin-bottom: 8px; word-wrap: break-word; overflow-wrap: break-word; }
        .receipt-header .name { font-weight: bold; margin-bottom: 2px; }
        .receipt-block { margin-bottom: 8px; overflow-wrap: break-word; word-wrap: break-word; }
        .receipt-block .label { font-weight: bold; margin-bottom: 2px; }
        .receipt-block > div:last-child { word-break: break-word; }
        .receipt-products { width: 100%; table-layout: fixed; border-collapse: collapse; margin: 8px 0; font-size: {{ $fontSize }}px; }
        .receipt-products th, .receipt-products td { padding: 2px 2px; border-bottom: 1px dotted #333; text-align: left; word-wrap: break-word; overflow-wrap: break-word; word-break: break-word; }
        .receipt-products .col-name { width: 48%; }
        .receipt-products .col-qty { width: 14%; text-align: right; }
        .receipt-products .col-price { width: 18%; text-align: right; }
        .receipt-products .col-total { width: 20%; text-align: right; }
        .receipt-total { margin-top: 12px; padding-top: 8px; border-top: 2px solid #000; font-weight: bold; font-size: {{ $fontSize + 1 }}px; }
        .receipt-footer { text-align: center; margin-top: 12px; padding-top: 8px; border-top: 1px dashed #000; font-size: {{ $fontSize - 1 }}px; }
    </style>
</head>
<body>
    <div class="receipt-inner">
    <div class="receipt-header">
        @if($entreprise && $entreprise->nom)<div class="name">{{ $entreprise->nom }}</div>@endif
        @if($entreprise && $entreprise->adresse)<div>{{ $entreprise->adresse }}</div>@endif
        <div>REÇU BANCAIRE / PAIEMENT</div>
    </div>
    @if($document->agence && ($document->agence->libelle ?? $document->agence->identifiant))
    <div class="receipt-block">
        <div class="label">Agence</div>
        <div>{{ $document->agence->libelle ?? $document->agence->identifiant }}</div>
    </div>
    @endif
    <div class="receipt-block">
        <div class="label">Date</div>
        <div>{{ $dateFacture }}</div>
    </div>
    <div class="receipt-block">
        <div class="label">Référence / Facture</div>
        <div>{{ $document->code_facture ?? $document->code ?? '—' }}</div>
    </div>
    @if(!empty($document->vendeur))
    <div class="receipt-block">
        <div class="label">Caissier</div>
        <div>{{ is_object($document->vendeur) ? ($document->vendeur->nom_complet ?? $document->vendeur->nom ?? $document->vendeur->name ?? '') : $document->vendeur }}</div>
    </div>
    @endif
    @if(!empty($document->client))
    <div class="receipt-block">
        <div class="label">Client</div>
        <div>{{ is_object($document->client) ? ($document->client->nom ?? '') : $document->client }}</div>
    </div>
    @endif
    @if(count($lignes) > 0)
    <div class="receipt-block">
        <div class="label">Détail des articles</div>
        <table class="receipt-products">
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
    </div>
    @endif
    <div class="receipt-block">
        <div class="label">Montant TTC</div>
        <div class="receipt-total">{{ number_format($document->total_ttc ?? $document->montant_ttc ?? 0, 0, ',', ' ') }} FCFA</div>
    </div>
    @if(filled($document->commentaire))
    <div style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #000; white-space: pre-line;">
        <strong>Commentaire :</strong><br>{{ $document->commentaire }}
    </div>
    @endif

    <div class="receipt-footer">
        Merci pour votre confiance
    </div>
    </div>
</body>
</html>
