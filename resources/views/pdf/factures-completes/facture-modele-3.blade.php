<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture - {{ $facture->code_facture }}</title>
    <style type="text/css">
        @page { 
            size: 21cm 29.7cm; 
            margin: 0;
        }
        
        body {
            font-family: DejaVu Sans, sans-serif;
            line-height: 1.2;
            margin: 0;
            padding: 1cm;
            background: #f3f3f3;
            color: #434343;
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
        
        .invoice-title {
            color: #524d8f;
            font-size: 20pt;
            font-weight: bold;
            margin-bottom: 0.1cm;
        }
        
        .date-label {
            color: #434343;
            font-size: 10pt;
            font-weight: bold;
        }
        
        .decorative-line {
            width: 100%;
            max-width: 100%;
            height: 4px;
            background: #434343;
            margin: 0.2cm 0;
        }
        
        .office-address {
            color: #434343;
            font-size: 7.5pt;
        }
        
        .client-info {
            color: #434343;
            font-size: 7.5pt;
        }
        
        .table-header {
            background: transparent;
            color: #f3f3f3;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .table-header b {
            color: #f3f3f3;
        }
        
        .items-table {
            width: 100%;
            max-width: 100%;
        }
        
        .item-name {
            color: #434343;
            font-size: 7pt;
            font-weight: bold;
        }
        
        .item-description {
            color: #434343;
            font-size: 6.5pt;
        }
        
        .item-price {
            color: #434343;
            font-size: 7pt;
            text-align: center;
        }
        
        .item-quantity {
            color: #434343;
            font-size: 7pt;
            text-align: center;
        }
        
        .item-total {
            color: #434343;
            font-size: 7pt;
            text-align: right;
        }
        
        .total-due-label {
            color: #524d8f;
            font-size: 9pt;
            font-weight: bold;
        }
        
        .total-due-amount {
            color: #524d8f;
            font-size: 18pt;
            font-weight: bold;
        }
        
        .subtotal-label {
            color: #524d8f;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .tax-label {
            color: #434343;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .discount-label {
            color: #434343;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .amount-value {
            color: #524d8f;
            font-size: 7.5pt;
            text-align: right;
        }
        
        .terms-label {
            color: #434343;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .account-manager {
            color: #434343;
            font-size: 7pt;
        }
        
        .account-manager-name {
            color: #434343;
            font-size: 14pt;
        }
        
        .questions-label {
            color: #434343;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .contact-info {
            color: #434343;
            font-size: 7.5pt;
        }
        
        .social-link {
            color: #434343;
            font-size: 7pt;
            font-weight: bold;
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
    {{-- Logo à droite --}}
    <div style="text-align: right; margin-bottom: 0.3cm; padding: 0.2cm;">
        @if(file_exists(public_path('images/logo/logo-entreprise.jpg')))
            <img src="{{ public_path('images/logo/logo-entreprise.jpg') }}" alt="Logo" style="width: 80px; height: 100px;" />
        @elseif(file_exists(public_path('images/logo/logo-entreprise.png')))
            <img src="{{ public_path('images/logo/logo-entreprise.png') }}" alt="Logo" style="width: 80px; height: 100px;" />
        @elseif(file_exists(public_path('storage/logo/logo_entreprise.png')))
            <img src="{{ public_path('storage/logo/logo_entreprise.png') }}" alt="Logo" style="width: 80px; height: 100px;" />
        @elseif(file_exists(public_path('images/logo/logo.png')))
            <img src="{{ public_path('images/logo/logo.png') }}" alt="Logo" style="width: 80px; height: 100px;" />
        @endif
    </div>
    
    {{-- Titre INVOICE et Date --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="5" cellspacing="0">
        <tr>
            <td style="width: 60%; background: transparent; border: none; padding: 0.2cm">
                <p align="left" style="margin-bottom: 0.05cm" class="invoice-title">INVOICE.</p>
                <p align="left" class="date-label">Date: {{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : '[Date]' }}</p>
            </td>
        </tr>
    </table>
    
    {{-- Ligne décorative --}}
    <div class="decorative-line"></div>
    
    {{-- Notes d'impression --}}
    @if($facture->commentaire_impression)
        <table style="width: 100%; max-width: 100%; margin-bottom: 0.2cm;" cellpadding="5" cellspacing="0">
            <tr>
                <td style="background: #f3f3f3; border: 1px solid #434343; padding: 0.15cm;">
                    <p style="margin: 0; font-size: 7.5pt; line-height: 1.3;">
                        {!! $facture->commentaire_impression !!}
                    </p>
                </td>
            </tr>
        </table>
    @endif

    {{-- Adresse entreprise et Client --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="5" cellspacing="0">
        <tr valign="top">
            <td style="width: 40%; background: transparent; border: none; padding: 0.2cm">
                <p align="left" style="margin-bottom: 0.05cm" class="office-address">
                    <b>Office Address:</b>
                </p>
                <p align="left" style="margin-bottom: 0.05cm" class="office-address">
                    {{ $entreprise->adresse ?? 'Main Street, Number 06/B' }}
                </p>
                <p align="left" class="office-address">
                    @if($entreprise->ville)
                        {{ $entreprise->ville }}
                    @else
                        South Winbond, YK
                    @endif
                </p>
            </td>
            <td style="width: 60%; background: transparent; border: none; padding: 0.2cm">
                <p style="margin-bottom: 0.05cm" class="client-info">
                    <b>Client Name: </b>{{ $facture->client->nom ?? $facture->acheteur ?? 'Alisa Lumbert' }}
                </p>
                <p class="client-info">
                    <b>Phone: </b>{{ $facture->client->telephone ?? $entreprise->tel_1 ?? '+1 (231) 321 4232' }}
                </p>
            </td>
        </tr>
    </table>
    
    {{-- Ligne décorative --}}
    <div style="width: 100%; max-width: 100%; height: 20px; background: #434343; margin: 0.2cm 0;"></div>
    
    {{-- En-tête du tableau --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0" class="items-table">
        <tr valign="top">
            <td style="width: 15%; background: transparent; border: none; padding: 0cm">
                <p style="widows: 0; orphans: 0"><br/></p>
            </td>
            <td style="width: 30%; background: transparent; border: none; padding: 0cm">
                <p style="widows: 0; orphans: 0" class="table-header">
                    <b>Items Description</b>
                </p>
            </td>
            <td style="width: 20%; background: transparent; border: none; padding: 0cm">
                <p align="center" style="widows: 0; orphans: 0" class="table-header">
                    <b>Unit Price</b>
                </p>
            </td>
            <td style="width: 15%; background: transparent; border: none; padding: 0cm">
                <p align="center" style="widows: 0; orphans: 0" class="table-header">
                    <b>QTA</b>
                </p>
            </td>
            <td style="width: 20%; background: transparent; border: none; padding: 0cm">
                <p align="right" style="widows: 0; orphans: 0" class="table-header">
                    <b>Total Price</b>
                </p>
            </td>
        </tr>
    </table>
    
    {{-- Lignes d'articles --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        @foreach(($facture->lignes ?? []) as $ligne)
            <tr valign="top">
                <td style="width: 15%; background: transparent; border: none; padding: 0cm">
                    <p style="widows: 0; orphans: 0"><br/></p>
                </td>
                <td style="width: 30%; background: transparent; border: none; padding: 0cm">
                    <p style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="item-name">
                        {{ $ligne->nom ?? $ligne->article->nom ?? 'Items Name' }}
                    </p>
                    @if($ligne->description)
                        <p style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="item-description">
                            {{ $ligne->description }}
                        </p>
                    @endif
                </td>
                <td style="width: 20%; background: transparent; border: none; padding: 0cm">
                    <p align="center" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="item-price">
                        {{ \App\Support\NumberDisplay::format($ligne->prix_vente_ht, 2, ',', ' ') }} FCFA
                    </p>
                </td>
                @php
                    $quantite = $ligne->quantite ?? 0;
                    $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
                    $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                    $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                    $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                @endphp
                <td style="width: 15%; background: transparent; border: none; padding: 0cm">
                    <p align="center" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="item-quantity">
                        <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                        <span style="font-size: 8pt; color: #64748b;">
                            {{ $uniteAffichage }}
                        </span>
                        @if($quantitePieces)
                            <br/><span style="font-size: 7pt; color: #94a3b8;">
                                {{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}
                            </span>
                        @endif
                    </p>
                </td>
                <td style="width: 20%; background: transparent; border: none; padding: 0cm">
                    <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="item-total">
                        {{ \App\Support\NumberDisplay::format($ligne->total_ligne_ttc ?? ($ligne->quantite * $ligne->prix_vente_ht * (1 + ($ligne->taux_tva ?? 0) / 100)), 2, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
        @endforeach
    </table>
    
    {{-- Ligne décorative --}}
    <div class="decorative-line"></div>
    
    {{-- Totaux --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr valign="top">
            <td style="width: 50%; background: transparent; border: none; padding: 0cm">
                <p align="left" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="total-due-label">
                    TOTAL DUE:
                </p>
                <p align="left" style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p align="left" style="widows: 0; orphans: 0" class="total-due-amount">
                    {{ \App\Support\NumberDisplay::format($facture->montant_ttc ?? $facture->total_ttc ?? 0, 2, ',', ' ') }} FCFA
                </p>
                <p align="left" style="margin-top: 0.05cm; font-size: 7pt; color: #595959; widows: 0; orphans: 0;"><strong>Montant en lettres :</strong> {{ montant_en_lettres($facture->montant_ttc ?? $facture->total_ttc ?? 0) }}</p>
            </td>
            <td style="width: 25%; background: transparent; border: none; padding: 0cm">
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="subtotal-label">
                    Subtotal:
                </p>
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="tax-label">
                    Tax VAT {{ number_format(($facture->montant_tva ?? 0) / ($facture->montant_ht ?? 1) * 100, 0) }}%:
                </p>
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p align="right" style="widows: 0; orphans: 0" class="discount-label">
                    Discount {{ $facture->remise ? number_format(($facture->remise / ($facture->montant_ht ?? 1)) * 100, 0) : '0' }}%:
                </p>
            </td>
            <td style="width: 25%; background: transparent; border: none; padding: 0cm">
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="amount-value">
                    {{ \App\Support\NumberDisplay::format($facture->montant_ht ?? $facture->total_ht ?? 0, 2, ',', ' ') }} FCFA
                </p>
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="amount-value">
                    {{ \App\Support\NumberDisplay::format($facture->montant_tva ?? 0, 2, ',', ' ') }} FCFA
                </p>
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p align="right" style="widows: 0; orphans: 0" class="amount-value">
                    {{ \App\Support\NumberDisplay::format($facture->remise ?? 0, 2, ',', ' ') }} FCFA
                </p>
            </td>
        </tr>
    </table>
    
    {{-- Conditions et Account Manager --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr valign="top">
            <td style="width: 50%; background: transparent; border: none; padding: 0cm">
                <p align="left" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="terms-label">
                    Therm & Condition:
                </p>
                <p align="left" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="contact-info">
                    @if($facture->commentaire)
                        {{ $facture->commentaire }}
                    @else
                        Lorem ipsum dolor sit amet, consectetuer adipiscing elit.
                    @endif
                </p>
            </td>
            <td style="width: 50%; background: transparent; border: none; padding: 0cm">
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0" class="account-manager">
                    Account Manager:
                </p>
                <p align="right" style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p align="right" style="widows: 0; orphans: 0" class="account-manager-name">
                    {{ $facture->vendeur ?? $entreprise->contact1_nom ?? 'Adam Smith' }}
                </p>
            </td>
        </tr>
    </table>
    
    {{-- Questions et Contact --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr valign="top">
            <td style="width: 60%; background: transparent; border: none; padding: 0cm">
                <p style="margin-bottom: 0.05cm; widows: 0; margin-left: 0.15cm; orphans: 0" class="questions-label">
                    Questions?
                </p>
                <p style="margin-bottom: 0.05cm; widows: 0; margin-left: 0.15cm; orphans: 0" class="contact-info">
                    Email us at: {{ $entreprise->email ?? 'info@gmail.com' }}
                </p>
                <p style="widows: 0; margin-left: 0.15cm; orphans: 0" class="contact-info">
                    or call us at: {{ $entreprise->tel_1 ?? '+1 (231) 321 4232' }}
                </p>
            </td>
            <td style="width: 40%; background: transparent; border: none; padding: 0cm">
                <p style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p style="margin-bottom: 0.05cm; widows: 0; orphans: 0"><br/></p>
                <p style="widows: 0; margin-left: 1cm; orphans: 0" class="social-link">
                    {{ $entreprise->site_web ?? 'company_social.com' }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
