<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture {{ $facture->code_facture }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            font-size: 12px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .company-info {
            float: left;
            width: 50%;
        }

        .invoice-info {
            float: right;
            width: 40%;
            text-align: right;
        }

        .clear {
            clear: both;
        }

        .client-info {
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }

        .totals {
            float: right;
            width: 300px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .total-final {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px solid #333;
            padding-top: 5px;
        }

        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }

        @media print {
            body {
                margin: 0;
                padding: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>FACTURE DE VENTE DIRECTE</h1>
        <h2>{{ $facture->code_facture }}</h2>
    </div>

    <div class="company-info">
        <h3>VOTRE ENTREPRISE</h3>
        <p>Adresse de l'entreprise<br>
            Téléphone: +123 456 789<br>
            Email: contact@entreprise.com</p>
    </div>

    <div class="invoice-info">
        <p><strong>Date:</strong> {{ $facture->created_at->format('d/m/Y H:i') }}</p>
        <p><strong>Facture N°:</strong> {{ $facture->code_facture }}</p>
        <p><strong>Statut:</strong>
            @if($facture->statut === 'annulée')
                ANNULÉE
            @elseif($facture->statut === 'validée')
                VALIDÉE
            @elseif($facture->statut === 'en_attente')
                EN ATTENTE
            @else
                {{ strtoupper($facture->statut) }}
            @endif
        </p>
    </div>

    <div class="clear"></div>

    <div class="client-info">
        <h3>INFORMATIONS CLIENT</h3>
        <p><strong>Acheteur:</strong> {{ $facture->acheteur }}</p>
        @if($facture->client)
            <p><strong>Client:</strong> {{ $facture->client->nom }}</p>
        @endif
        @if($facture->commercial)
            <p><strong>Commercial:</strong> {{ $facture->commercial->nom }}</p>
        @endif
        <p><strong>Vendeur:</strong> {{ $facture->vendeur }}</p>
        <p><strong>Mode de paiement:</strong> {{ ucfirst($facture->mode_paiement) }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Article</th>
                <th>Quantité</th>
                <th>Prix HT</th>
                <th>TVA %</th>
                <th>Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($facture->lignes as $index => $ligne)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $ligne->article->nom ?? $ligne->nom }}</td>
                    <td>{{ $ligne->quantite }}</td>
                    <td>{{ number_format($ligne->prix_vente_ht, 0, ',', '.') }} FCFA</td>
                    <td>{{ $ligne->tva }}%</td>
                    <td>{{ number_format($ligne->quantite * $ligne->prix_vente_ht, 0, ',', '.') }} FCFA</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="total-row">
            <span>Total HT:</span>
            <span>{{ number_format($facture->total_ht, 0, ',', '.') }} FCFA</span>
        </div>
        <div class="total-row">
            <span>Total TVA:</span>
            <span>{{ number_format($facture->montant_tva ?? $facture->total_tva, 0, ',', '.') }} FCFA</span>
        </div>
        <div class="total-row">
            <span>Total Précompte:</span>
            <span>{{ number_format($facture->montant_precompte ?? 0, 0, ',', '.') }} FCFA</span>
        </div>
        <div class="total-row total-final">
            <span>Total TTC:</span>
            <span>{{ number_format($facture->total_ttc, 0, ',', '.') }} FCFA</span>
        </div>
        @if($facture->acompte > 0)
            <div class="total-row">
                <span>Acompte:</span>
                <span>{{ number_format($facture->acompte, 0, ',', '.') }} FCFA</span>
            </div>
            <div class="total-row total-final">
                <span>Solde à payer:</span>
                <span>{{ number_format($facture->total_ttc - $facture->acompte, 0, ',', '.') }} FCFA</span>
            </div>
        @endif
    </div>

    <div class="clear"></div>

    @if($facture->statut === 'annulée')
        <div style="margin-top: 30px; padding: 15px; background-color: #ffe6e6; border: 1px solid #ff9999;">
            <h3 style="color: #cc0000; margin: 0;">FACTURE ANNULÉE</h3>
            <p style="margin: 10px 0 0 0;"><strong>Motif:</strong> {{ $facture->motif_annulation }}</p>
            <p style="margin: 5px 0 0 0;"><strong>Date d'annulation:</strong>
                {{ $facture->date_annulation->format('d/m/Y H:i') }}</p>
        </div>
    @endif

    <div class="footer">
        <p>Merci de votre confiance</p>
        <p>Cette facture est générée automatiquement par le système ExSafe</p>
    </div>
</body>

</html>
