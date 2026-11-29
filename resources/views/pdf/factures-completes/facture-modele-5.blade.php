<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture - {{ $facture->code_facture }}</title>
    <style type="text/css">
        @page { 
            size: 21cm 29.7cm; 
            margin: 1cm;
        }
        
        body {
            font-family: DejaVu Sans, sans-serif;
            line-height: 1.2;
            margin: 0;
            padding: 0;
            background: transparent;
            font-size: 7pt;
        }
        
        p {
            line-height: 1.2;
            text-align: left;
            margin-bottom: 0.1cm;
            orphans: 2;
            widows: 2;
        }
        
        table {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
        }
        
        td {
            padding: 3px;
            font-size: 7pt;
        }
        
        .header-banner {
            width: 100%;
            max-width: 100%;
            height: 60px;
            background: #434343;
            margin-bottom: 0.3cm;
        }
        
        .invoice-title {
            font-size: 20pt;
            margin-top: 0.2cm;
            color: #ffffff;
            text-align: center;
        }
        
        .invoice-info-label {
            font-size: 8pt;
            font-weight: bold;
        }
        
        .invoice-info-value {
            font-size: 8pt;
        }
        
        .billed-to-label {
            font-size: 8pt;
            font-weight: bold;
        }
        
        .billed-to-value {
            font-size: 8pt;
        }
        
        .table-header {
            border-top: none;
            border-bottom: 1.00pt solid #000000;
            border-left: none;
            border-right: none;
            padding-top: 0cm;
            padding-bottom: 0.1cm;
            padding-left: 0cm;
            padding-right: 0cm;
            font-size: 8pt;
            font-weight: bold;
        }
        
        .table-row {
            border-top: 1.00pt solid #000000;
            border-bottom: none;
            border-left: none;
            border-right: none;
            padding-top: 0.1cm;
            padding-bottom: 0cm;
            padding-left: 0cm;
            padding-right: 0cm;
        }
        
        .table-row-last {
            border-top: none;
            border-bottom: 1.00pt solid #000000;
            border-left: none;
            border-right: none;
            padding-top: 0cm;
            padding-bottom: 0.1cm;
            padding-left: 0cm;
            padding-right: 0cm;
        }
        
        .description-cell {
            font-size: 7.5pt;
        }
        
        .quantity-cell {
            font-size: 7.5pt;
            text-align: center;
        }
        
        .rate-cell {
            font-size: 7.5pt;
            text-align: right;
        }
        
        .amount-cell {
            font-size: 7.5pt;
            text-align: right;
        }
        
        .subtotal-label {
            font-size: 8pt;
            font-weight: bold;
        }
        
        .subtotal-value {
            font-size: 8pt;
            text-align: right;
        }
        
        .tax-label {
            font-size: 8pt;
            font-weight: bold;
        }
        
        .tax-value {
            font-size: 8pt;
            text-align: right;
        }
        
        .total-label {
            font-size: 9pt;
            font-weight: bold;
        }
        
        .total-value {
            font-size: 9pt;
            text-align: right;
            font-weight: bold;
        }
        
        .notes-label {
            font-size: 8pt;
            font-weight: bold;
        }
        
        .notes-value {
            font-size: 7.5pt;
        }
    </style>
    <style>
        table.table th, table.table td,
        table.items-table th, table.items-table td {
            text-align: center !important;
            vertical-align: middle !important;
        }
    </style>
</head>
<body>
    {{-- Bannière header --}}
    <div class="header-banner">
        <p align="center" class="invoice-title">{{ $entreprise->nom ?? 'INVOICE' }}</p>
    </div>
    
    {{-- Notes d'impression --}}
    @if($facture->commentaire_impression)
        <table style="width: 100%; max-width: 100%; margin-bottom: 0.2cm;" cellpadding="3" cellspacing="0">
            <tr>
                <td style="background: #f5f5f5; border: 1px solid #000000; padding: 0.15cm;">
                    <p style="margin: 0; font-size: 7.5pt; line-height: 1.3;">
                        {!! $facture->commentaire_impression !!}
                    </p>
                </td>
            </tr>
        </table>
    @endif

    {{-- Informations facture et client --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr valign="top">
            <td style="width: 50%; background: transparent; border: none; padding: 0cm">
                <p style="margin-bottom: 0.05cm" class="invoice-info-label">
                    Invoice #: {{ $facture->code_facture }}
                </p>
                <p style="margin-bottom: 0.05cm" class="invoice-info-label">
                    Date: {{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : '[Date]' }}
                </p>
                <p class="invoice-info-label">
                    Due Date: {{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : '[Date]' }}
                </p>
            </td>
            <td style="width: 50%; background: transparent; border: none; padding: 0cm">
                <p style="margin-bottom: 0.05cm" class="billed-to-label">
                    Billed To:
                </p>
                <p style="margin-bottom: 0.05cm" class="billed-to-value">
                    {{ $facture->client->nom ?? $facture->acheteur ?? '[Client Name]' }}
                </p>
                <p class="billed-to-value">
                    @if($facture->client && $facture->client->adresse)
                        {{ $facture->client->adresse }}
                    @else
                        [Client Address]
                    @endif
                </p>
            </td>
        </tr>
    </table>
    
    <p style="margin-bottom: 0.1cm"><br/></p>
    
    {{-- En-tête du tableau --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr>
            <td style="width: 50%;" class="table-header">
                <p>Description</p>
            </td>
            <td style="width: 15%;" class="table-header">
                <p align="center">Quantity</p>
            </td>
            <td style="width: 17.5%;" class="table-header">
                <p align="right">Rate</p>
            </td>
            <td style="width: 17.5%;" class="table-header">
                <p align="right">Amount</p>
            </td>
        </tr>
    </table>
    
    {{-- Lignes d'articles --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        @foreach(($facture->lignes ?? []) as $index => $ligne)
            <tr>
                <td style="width: 50%;" class="{{ $index === count($facture->lignes ?? []) - 1 ? 'table-row-last' : 'table-row' }}">
                    <p class="description-cell">
                        {{ $ligne->nom ?? $ligne->article->nom ?? 'Item Description' }}
                        @if($ligne->description)
                            <br/><span style="font-size: 7pt; color: #666;">{{ $ligne->description }}</span>
                        @endif
                    </p>
                </td>
                <td style="width: 15%;" class="{{ $index === count($facture->lignes ?? []) - 1 ? 'table-row-last' : 'table-row' }}">
                    @php
                        $quantite = $ligne->quantite ?? 0;
                        $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
                        $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                        $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                        $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                    @endphp
                    <p class="quantity-cell">
                        <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                        <span style="font-size: 6.5pt; color: #64748b;">
                            {{ $uniteAffichage }}
                        </span>
                        @if($quantitePieces)
                            <br/><span style="font-size: 5.5pt; color: #94a3b8;">
                                {{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}
                            </span>
                        @endif
                        <br/><span style="font-size: 6.5pt;">{{ $uniteAffichage }}</span>
                    </p>
                </td>
                <td style="width: 17.5%;" class="{{ $index === count($facture->lignes ?? []) - 1 ? 'table-row-last' : 'table-row' }}">
                    <p class="rate-cell">
                        {{ \App\Support\NumberDisplay::format($ligne->prix_vente_ht, 2, ',', ' ') }} FCFA
                    </p>
                </td>
                <td style="width: 17.5%;" class="{{ $index === count($facture->lignes ?? []) - 1 ? 'table-row-last' : 'table-row' }}">
                    <p class="amount-cell">
                        {{ \App\Support\NumberDisplay::format($ligne->total_ligne_ttc ?? ($ligne->quantite * $ligne->prix_vente_ht * (1 + ($ligne->taux_tva ?? 0) / 100)), 2, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
        @endforeach
    </table>
    
    <p style="margin-bottom: 0.1cm"><br/></p>
    
    {{-- Totaux --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr>
            <td style="width: 65%; background: transparent; border: none; padding: 0cm">
                <p><br/></p>
            </td>
            <td style="width: 17.5%; background: transparent; border: none; padding: 0cm">
                <p align="right" class="subtotal-label">Subtotal:</p>
            </td>
            <td style="width: 17.5%; background: transparent; border: none; padding: 0cm">
                <p align="right" class="subtotal-value">
                    {{ \App\Support\NumberDisplay::format($facture->montant_ht ?? $facture->total_ht ?? 0, 2, ',', ' ') }} FCFA
                </p>
            </td>
        </tr>
        <tr>
            <td style="width: 65%; background: transparent; border: none; padding: 0cm">
                <p><br/></p>
            </td>
            <td style="width: 17.5%; background: transparent; border: none; padding: 0cm">
                <p align="right" class="tax-label">Tax ({{ number_format(($facture->montant_tva ?? 0) / ($facture->montant_ht ?? 1) * 100, 0) }}%):</p>
            </td>
            <td style="width: 17.5%; background: transparent; border: none; padding: 0cm">
                <p align="right" class="tax-value">
                    {{ \App\Support\NumberDisplay::format($facture->montant_tva ?? 0, 2, ',', ' ') }} FCFA
                </p>
            </td>
        </tr>
        <tr>
            <td style="width: 65%; background: transparent; border: none; padding: 0cm">
                <p><br/></p>
            </td>
            <td style="width: 17.5%; background: transparent; border: none; padding: 0cm">
                <p align="right" class="total-label">Total:</p>
            </td>
            <td style="width: 17.5%; background: transparent; border: none; padding: 0cm">
                <p align="right" class="total-value">
                    {{ \App\Support\NumberDisplay::format($facture->montant_ttc ?? $facture->total_ttc ?? 0, 2, ',', ' ') }} FCFA
                </p>
            </td>
        </tr>
        <tr>
            <td colspan="3" style="background: transparent; border: none; padding: 0.05cm 0cm; font-size: 7pt;">
                <p style="margin: 0;"><strong>Montant en lettres :</strong> {{ montant_en_lettres($facture->montant_ttc ?? $facture->total_ttc ?? 0) }}</p>
            </td>
        </tr>
    </table>
    
    <p style="margin-bottom: 0.1cm"><br/></p>
    
    {{-- Notes --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr>
            <td style="width: 100%; background: transparent; border: none; padding: 0cm">
                <p class="notes-label">Notes:</p>
                <p class="notes-value">
                    @if($facture->commentaire)
                        {{ $facture->commentaire }}
                    @else
                        Thank you for your business!
                    @endif
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
