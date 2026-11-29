<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture - {{ $facture->code_facture }}</title>
    <style type="text/css">
        @page { 
            size: 21cm 29.7cm; 
            margin-left: 1cm; 
            margin-right: 1cm; 
            margin-top: 1cm; 
            margin-bottom: 0.8cm;
        }
        
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #595959;
            line-height: 1.2;
            margin: 0;
            padding: 0;
            font-size: 8pt;
        }
        
        p {
            widows: 2;
            orphans: 2;
            margin-bottom: 0.1cm;
            color: #595959;
            line-height: 1.2;
            text-align: left;
        }
        
        table {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        
        td {
            padding: 3px;
            font-size: 8pt;
        }
        
        .header-logo {
            text-align: right;
            margin-top: 0.05cm;
            margin-bottom: 0.2cm;
        }
        
        .header-logo img {
            width: 70px;
            height: 25px;
        }
        
        .entreprise-logo {
            float: right;
            width: 80px;
            height: 60px;
            margin-top: 0.05cm;
        }
        
        .entreprise-logo img {
            width: 80px;
            height: 60px;
        }
        
        .entreprise-header {
            position: relative;
            margin-bottom: 0.2cm;
        }
        
        .entreprise-nom {
            color: #984806;
            font-size: 12pt;
            font-weight: bold;
            margin-bottom: 0.1cm;
        }
        
        .facture-numero {
            text-align: center;
            text-transform: uppercase;
            color: #984806;
            font-size: 14pt;
            margin-top: 0.1cm;
            margin-bottom: 0.1cm;
        }
        
        .table-header {
            background: #984806;
            color: #ffffff;
            text-transform: uppercase;
            font-size: 8pt;
            text-align: center;
            border-bottom: 1px solid #d9d9d9;
            padding: 4px;
        }
        
        .table-row {
            border-top: 1px solid #d9d9d9;
            border-bottom: 1px solid #d9d9d9;
            padding: 3px;
        }
        
        .table-row td {
            font-size: 7.5pt;
            padding: 3px;
        }
        
        .totals-table {
            width: 45%;
            max-width: 45%;
            margin-left: auto;
            margin-top: 0.3cm;
        }
        
        .total-label {
            color: #984806;
            font-size: 8pt;
            text-transform: uppercase;
            border-top: 1px solid #d9d9d9;
            border-bottom: 1px solid #d9d9d9;
            padding: 3px;
        }
        
        .total-ttc-label {
            color: #984806;
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            border-top: 1px solid #d9d9d9;
            padding: 3px;
        }
        
        .total-value {
            text-align: right;
            font-size: 8pt;
            padding: 3px;
        }
        
        .total-ttc-value {
            text-align: right;
            font-size: 9pt;
            font-weight: bold;
            padding: 3px;
        }
        
        .footer {
            margin-top: 0.3cm;
            border-top: 1px solid #95b3d9;
            padding-top: 0.1cm;
            padding-left: 0.1cm;
            font-size: 7pt;
        }
        
        .tva-note {
            text-align: center;
            font-style: italic;
            margin-top: 0.1cm;
            font-size: 7pt;
        }
        
        .info-text {
            font-size: 7.5pt;
            line-height: 1.2;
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
    {{-- Header entreprise avec logo --}}
    <div class="entreprise-header">
        <div class="header-logo">
            @if(file_exists(public_path('images/logo/logo-entreprise.jpg')))
                <img src="{{ public_path('images/logo/logo-entreprise.jpg') }}" alt="Logo" />
            @elseif(file_exists(public_path('images/logo/logo-entreprise.png')))
                <img src="{{ public_path('images/logo/logo-entreprise.png') }}" alt="Logo" />
            @elseif(file_exists(public_path('storage/logo/logo_entreprise.png')))
                <img src="{{ public_path('storage/logo/logo_entreprise.png') }}" alt="Logo" />
            @elseif(file_exists(public_path('images/logo/logo.png')))
                <img src="{{ public_path('images/logo/logo.png') }}" alt="Logo" />
            @endif
        </div>
        <p class="entreprise-nom">{{ $entreprise->nom ?? '[Le nom de l\'association]' }}</p>
        <div style="clear: both;"></div>
    </div>
    
    {{-- Informations entreprise et banque --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr valign="top">
            <td style="width: 45%; border: none; padding: 0cm" class="info-text">
                <p style="margin-top: 0.05cm; widows: 2; orphans: 2">
                    {{ $entreprise->adresse ?? '[Adresse]' }}<br/>
                    @if($entreprise->siret)
                        SIRET: {{ $entreprise->siret }}<br/>
                    @endif
                    @if($entreprise->tel_1)
                        Tél: {{ $entreprise->tel_1 }}<br/>
                    @endif
                </p>
            </td>
            <td style="width: 45%; border: none; padding: 0cm" class="info-text">
                <p style="margin-top: 0.05cm; margin-bottom: 0.05cm; widows: 2; orphans: 2">
                    @if($entreprise->banque_nom ?? false)
                        {{ $entreprise->banque_nom }}<br/>
                    @else
                        [Nom de la banque]<br/>
                    @endif
                    @if($entreprise->banque_swift ?? false)
                        SWIFT/BIC: {{ $entreprise->banque_swift }}<br/>
                    @else
                        SWIFT/BIC: [SWIFT/BIC]<br/>
                    @endif
                    @if($entreprise->banque_iban ?? false)
                        Numéro de compte bancaire: {{ $entreprise->banque_iban }}
                    @else
                        Numéro de compte bancaire: [Compte bancaire (IBAN)]
                    @endif
                </p>
            </td>
        </tr>
        <tr>
            <td colspan="2" valign="top" style="background: transparent; border: none; padding: 0cm">
                <p class="facture-numero">
                    Facture № {{ $facture->code_facture }}
                </p>
            </td>
        </tr>
    </table>
    
    {{-- Notes d'impression --}}
    @if($facture->commentaire_impression)
        <table style="width: 100%; max-width: 100%; margin-bottom: 0.2cm;" cellpadding="3" cellspacing="0">
            <tr>
                <td style="background: #f9f9f9; border: 1px solid #d9d9d9; padding: 0.15cm;">
                    <p style="margin: 0; font-size: 7.5pt; line-height: 1.3;">
                        {!! $facture->commentaire_impression !!}
                    </p>
                </td>
            </tr>
        </table>
    @endif

    {{-- Tableau principal avec destinataire et articles --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <thead>
            <tr>
                <td colspan="3" style="width: 40%; background: #ffffff; border: none; padding: 0cm">
                    <p style="margin-top: 0.05cm; text-transform: uppercase; orphans: 2; widows: 2; font-size: 9pt; font-weight: bold">
                        DESTINATAIRE
                    </p>
                </td>
                <td colspan="3" style="width: 10%; background: #ffffff; border: none; padding: 0cm">
                    <p style="widows: 2; orphans: 2"><br/></p>
                </td>
                <td rowspan="2" colspan="3" style="width: 50%; background: #ffffff; border: none; padding: 0cm" class="info-text">
                    <p style="margin-bottom: 0.05cm; widows: 2; text-transform: uppercase; orphans: 2">
                        Date de facturation: {{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : '[Date]' }}
                    </p>
                    <p style="margin-bottom: 0.05cm; widows: 2; text-transform: uppercase; orphans: 2; font-size: 8pt; font-weight: bold">
                        Échéance: {{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : '[Date]' }}
                    </p>
                </td>
            </tr>
            <tr>
                <td colspan="4" style="width: 50%; valign: top; background: #ffffff; border: none; padding: 0cm" class="info-text">
                    <p style="margin-bottom: 0.05cm; widows: 2; orphans: 2; text-transform: uppercase">
                        {{ $facture->client->nom ?? $facture->acheteur ?? '[Nom de l\'entreprise du client]' }}
                    </p>
                    <p style="widows: 2; orphans: 2; text-transform: uppercase">
                        @if($facture->client && $facture->client->adresse)
                            {{ $facture->client->adresse }}<br/>
                        @else
                            [Adresse de l'entreprise du client]<br/>
                        @endif
                        @if($facture->client && ($facture->client->siret ?? false))
                            SIRET: {{ $facture->client->siret }}<br/>
                        @else
                            SIRET: [SIRET du client]<br/>
                        @endif
                        @if($facture->client && ($facture->client->nui || $facture->client->num_contribuable))
                            No de TVA: {{ $facture->client->nui ?? $facture->client->num_contribuable }}<br/>
                        @else
                            No de TVA: [Numéro de TVA du client]<br/>
                        @endif
                        @if($facture->client && $facture->client->rcc)
                            RCC: {{ $facture->client->rcc }}<br/>
                        @endif
                    </p>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="width: 30%;" class="table-header">
                    <p style="margin-top: 0.05cm; orphans: 2; widows: 2; text-transform: uppercase; text-align: center">
                        DÉSIGNATION
                    </p>
                </td>
                <td colspan="2" style="width: 15%;" class="table-header">
                    <p style="margin-top: 0.05cm; orphans: 2; widows: 2; text-transform: uppercase; text-align: center">
                        QUANTITÉ
                    </p>
                </td>
                <td colspan="2" style="width: 15%;" class="table-header">
                    <p style="margin-top: 0.05cm; orphans: 2; widows: 2; text-transform: uppercase; text-align: center">
                        PRIX
                    </p>
                </td>
                <td style="width: 15%;" class="table-header">
                    <p style="margin-top: 0.05cm; orphans: 2; widows: 2; text-transform: uppercase; text-align: center">
                        TOTAL
                    </p>
                </td>
                <td style="width: 15%;" class="table-header">
                    <p style="margin-top: 0.05cm; orphans: 2; widows: 2; text-transform: uppercase; text-align: center">
                        TVA
                    </p>
                </td>
            </tr>
        </thead>
        <tbody>
            @foreach(($facture->lignes ?? []) as $ligne)
                <tr>
                    <td colspan="2" style="width: 30%;" class="table-row">
                        <p style="margin-top: 0.1cm; orphans: 2; widows: 2">
                            <strong>{{ $ligne->nom ?? $ligne->article->nom ?? 'Article' }}</strong><br/>
                            @if($ligne->description)
                                <span style="font-size: 7pt; color: #6b7280;">{{ $ligne->description }}</span>
                            @endif
                        </p>
                    </td>
                    @php
                        $quantite = $ligne->quantite ?? 0;
                        $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
                        $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                        $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                        $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                    @endphp
                    <td colspan="2" style="width: 15%;" class="table-row">
                        <p style="margin-top: 0.1cm; orphans: 2; widows: 2; text-align: center">
                            <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                            <span style="font-size: 7pt; color: #64748b;">
                                {{ $uniteAffichage }}
                            </span>
                            @if($quantitePieces)
                                <br/><span style="font-size: 6pt; color: #94a3b8;">
                                    {{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}
                                </span>
                            @endif
                            <br/><span style="font-size: 7pt;">{{ $uniteAffichage }}</span>
                        </p>
                    </td>
                    <td colspan="2" style="width: 15%;" class="table-row">
                        <p style="margin-top: 0.1cm; orphans: 2; widows: 2; text-align: center">
                            {{ number_format($ligne->prix_vente_ht, 0, ',', ' ') }} FCFA
                        </p>
                    </td>
                    <td style="width: 15%;" class="table-row">
                        <p style="margin-top: 0.1cm; orphans: 2; widows: 2; text-align: center">
                            {{ number_format($ligne->total_ligne_ttc ?? ($ligne->quantite * $ligne->prix_vente_ht * (1 + ($ligne->taux_tva ?? 0) / 100)), 0, ',', ' ') }} FCFA
                        </p>
                    </td>
                    <td style="width: 15%;" class="table-row">
                        <p style="margin-top: 0.1cm; orphans: 2; widows: 2; text-align: center">
                            {{ \App\Support\NumberDisplay::format($ligne->taux_tva ?? 0, 2, ',', ' ') }}%
                        </p>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    
    {{-- Tableau des totaux --}}
    <div align="right">
        <table class="totals-table" cellpadding="3" cellspacing="0">
            <tr>
                <td style="width: 50%; border: none; padding: 0cm">
                    <p style="text-transform: uppercase; widows: 2; margin-top: 0.05cm; orphans: 2"><br/></p>
                </td>
                <td style="width: 30%;" class="total-label">
                    <p style="text-transform: uppercase; widows: 2; margin-top: 0.05cm; orphans: 2">
                        TOTAL
                    </p>
                </td>
                <td style="width: 20%;" class="total-label">
                    <p class="total-value" style="margin-top: 0.05cm; orphans: 2; widows: 2">
                        {{ number_format($facture->montant_ht ?? $facture->total_ht ?? 0, 0, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
            <tr>
                <td style="width: 50%; border: none; padding: 0cm">
                    <p style="text-transform: uppercase; widows: 2; margin-top: 0.05cm; orphans: 2"><br/></p>
                </td>
                <td style="width: 30%;" class="total-label">
                    <p style="text-transform: uppercase; widows: 2; margin-top: 0.05cm; orphans: 2">
                        TVA
                    </p>
                </td>
                <td style="width: 20%;" class="total-label">
                    <p class="total-value" style="margin-top: 0.05cm; widows: 2; orphans: 2">
                        {{ number_format($facture->montant_tva ?? 0, 0, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
            <tr>
                <td style="width: 50%; border: none; padding: 0cm">
                    <p style="text-transform: uppercase; widows: 2; margin-top: 0.05cm; orphans: 2"><br/></p>
                </td>
                <td style="width: 30%;" class="total-ttc-label">
                    <p style="text-transform: uppercase; widows: 2; margin-top: 0.05cm; orphans: 2">
                        Total TTC
                    </p>
                </td>
                <td style="width: 20%;" class="total-ttc-label">
                    <p class="total-ttc-value" style="margin-top: 0.05cm; orphans: 2; widows: 2">
                        {{ number_format($facture->montant_ttc ?? $facture->total_ttc ?? 0, 0, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
            <tr>
                <td colspan="3" style="border: none; padding: 0.1cm 0cm; font-size: 7pt; color: #595959;">
                    <p style="margin: 0; orphans: 2; widows: 2"><strong>Montant en lettres :</strong> {{ montant_en_lettres($facture->montant_ttc ?? $facture->total_ttc ?? 0) }}</p>
                </td>
            </tr>
            <tr>
                <td colspan="3" valign="bottom" style="border: none; padding: 0cm">
                    <p class="tva-note" style="margin-top: 0.1cm; orphans: 2; widows: 2">
                        @if(($facture->montant_tva ?? 0) == 0)
                            <i>TVA non applicable en vertu de l'article 293 B du CGI</i>
                        @endif
                    </p>
                </td>
            </tr>
        </table>
    </div>
    
    {{-- Footer avec numéro de page --}}
    <div class="footer">
        <p style="line-height: 100%; margin-right: 0.1cm; margin-top: 0.3cm; margin-bottom: 0cm">
            Page <span style="background: #c0c0c0">1</span>
        </p>
    </div>
</body>
</html>
