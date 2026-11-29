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
        
        .facture-title {
            color: #125b57;
            font-size: 24pt;
            font-weight: bold;
        }
        
        .facture-info {
            color: #000000;
            font-size: 7.5pt;
        }
        
        .entreprise-name {
            color: #125b57;
            font-size: 14pt;
            font-weight: bold;
        }
        
        .entreprise-contact {
            color: #000000;
            font-size: 7.5pt;
        }
        
        .facture-a-label {
            color: #125b57;
            font-size: 10pt;
            font-weight: bold;
        }
        
        .client-name {
            color: #000000;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .client-info {
            color: #000000;
            font-size: 7.5pt;
        }
        
        .table-header {
            background: #125b57;
            color: #ffffff;
            border: 1.50pt solid #125b57;
            padding: 4px;
            text-align: center;
            font-size: 9pt;
            font-weight: bold;
        }
        
        .table-cell {
            background: #ffffff;
            border: 1.50pt solid #125b57;
            padding: 4px;
        }
        
        .article-name {
            color: #000000;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .article-description {
            color: #595959;
            font-size: 7pt;
        }
        
        .montant-ht {
            background: #ffffff;
            border: 1.50pt solid #125b57;
            padding: 4px;
        }
        
        .tva-row {
            background: #ffffff;
            border: 1.50pt solid #125b57;
            padding: 4px;
        }
        
        .total-ttc {
            background: #125b57;
            color: #ffffff;
            border: 1.50pt solid #125b57;
            padding: 4px;
        }
        
        .total-ttc-label {
            font-size: 10pt;
            font-weight: bold;
        }
        
        .total-ttc-amount {
            font-size: 12pt;
            font-weight: bold;
            text-align: right;
        }
        
        .conditions-label {
            color: #000000;
            font-size: 8pt;
            font-weight: bold;
        }
        
        .footer-info {
            color: #000000;
            font-size: 7.5pt;
            text-align: center;
        }
        
        ul {
            list-style: none;
            padding-left: 0;
            margin: 0.1cm 0;
        }
        
        li {
            margin-bottom: 0.05cm;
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
    {{-- Header avec formes décoratives et informations --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr>
            <td style="width: 20%; background: transparent; border: none; padding: 0.1cm">
                @if(file_exists(public_path('images/logo/logo-entreprise.jpg')))
                    <img src="{{ public_path('images/logo/logo-entreprise.jpg') }}" alt="Logo" style="width: 100%; max-width: 150px; height: auto;" />
                @elseif(file_exists(public_path('images/logo/logo-entreprise.png')))
                    <img src="{{ public_path('images/logo/logo-entreprise.png') }}" alt="Logo" style="width: 100%; max-width: 150px; height: auto;" />
                @endif
            </td>
            <td style="width: 30%; background: transparent; border: none; padding: 0.1cm">
                <p style="line-height: 108%; margin-bottom: 0.1cm" class="facture-title">
                    FACTURE
                </p>
                <ul>
                    <li><p style="line-height: 108%; margin-bottom: 0.05cm" class="facture-info">
                        <b>N de facture </b>: {{ $facture->code_facture }}
                    </p></li>
                    <li><p style="line-height: 108%; margin-bottom: 0.05cm" class="facture-info">
                        <b>Date de facturation </b>: {{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : '[Date]' }}
                    </p></li>
                    <li><p style="line-height: 108%; margin-bottom: 0.05cm" class="facture-info">
                        <b>Echéance</b>: {{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : '[Date]' }}
                    </p></li>
                </ul>
            </td>
            <td style="width: 50%; background: transparent; border: none; padding: 0.1cm">
                <p style="line-height: 100%; margin-bottom: 0.05cm" class="entreprise-name">
                    {{ $entreprise->nom ?? 'PAGE WORD STE' }}
                </p>
                <ul>
                    <li><p style="line-height: 100%; margin-bottom: 0.05cm" class="entreprise-contact">
                        {{ $entreprise->tel_1 ?? '+00-00-00-00-00' }}
                    </p></li>
                    <li><p style="line-height: 100%; margin-bottom: 0.05cm" class="entreprise-contact">
                        {{ $entreprise->email ?? 'info@page-word.com' }}
                    </p></li>
                    <li><p style="line-height: 100%; margin-bottom: 0.05cm" class="entreprise-contact">
                        {{ $entreprise->site_web ?? 'www.page-word.com' }}
                    </p></li>
                    <li><p style="line-height: 100%; margin-bottom: 0.05cm" class="entreprise-contact">
                        {{ $entreprise->adresse ?? 'Adresse xxxxxxxxxxxxxx' }}
                    </p></li>
                </ul>
            </td>
        </tr>
    </table>
    
    <p style="line-height: 108%; margin-bottom: 0.1cm"><br/></p>
    <p style="line-height: 108%; margin-bottom: 0.1cm"><br/></p>
    
    {{-- Notes d'impression --}}
    @if($facture->commentaire_impression)
        <table style="width: 100%; max-width: 100%; margin-bottom: 0.2cm;" cellpadding="3" cellspacing="0">
            <tr>
                <td style="background: #f0f0f0; border: 1px solid #125b57; padding: 0.15cm;">
                    <p style="margin: 0; font-size: 7.5pt; line-height: 1.3;">
                        {!! $facture->commentaire_impression !!}
                    </p>
                </td>
            </tr>
        </table>
    @endif
    
    {{-- Facturé à et Envoyé à --}}
    <p style="line-height: 108%; margin-bottom: 0.15cm">
        {{-- Facturé à --}}
        <div style="float: left; width: 280px; height: 100px; margin-right: 0.5cm;">
            {{-- Forme décorative --}}
        </div>
        <div style="float: left; width: 7cm; border: none; padding: 0cm; background: #ffffff">
            <p style="line-height: 108%; margin-bottom: 0.05cm" class="facture-a-label">
                Facturé à
            </p>
            <p style="line-height: 90%; margin-bottom: 0.05cm" class="client-name">
                {{ $facture->client->nom ?? $facture->acheteur ?? 'Jhon doe' }}
            </p>
            <p style="line-height: 90%; margin-bottom: 0.05cm" class="client-info">
                {{ $facture->client->adresse ?? 'adresse xxxxxxxxxxxxxxxxxxxx' }}
            </p>
            <p style="line-height: 90%; margin-bottom: 0.05cm" class="client-info">
                {{ $facture->client->ville ?? 'xxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}
            </p>
            <p style="line-height: 90%; margin-bottom: 0.05cm" class="client-info">
                {{ $facture->client->telephone ?? 'xxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}
            </p>
        </div>
        
        {{-- Envoyé à --}}
        <div style="float: left; width: 270px; height: 100px; margin-left: 0.5cm;">
            {{-- Forme décorative --}}
        </div>
        <div style="float: left; width: 7cm; border: none; padding: 0cm; background: #ffffff">
            <p style="line-height: 108%; margin-bottom: 0.05cm" class="facture-a-label">
                Envoyé à
            </p>
            <p style="line-height: 108%; margin-bottom: 0.05cm" class="client-name">
                {{ $facture->client->nom ?? $facture->acheteur ?? 'Jhon doe' }}
            </p>
            <p style="line-height: 108%; margin-bottom: 0.05cm" class="client-info">
                {{ $facture->client->adresse ?? 'adresse xxxxxxxxxxxxxxxxxxxx' }}
            </p>
            <p style="line-height: 108%; margin-bottom: 0.05cm" class="client-info">
                {{ $facture->client->ville ?? 'xxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}
            </p>
            <p style="line-height: 108%; margin-bottom: 0.05cm" class="client-info">
                {{ $facture->client->telephone ?? 'xxxxxxxxxxxxxxxxxxxxxxxxxxxx' }}
            </p>
        </div>
        
        <div style="clear: both;"></div>
    </p>
    
    <p style="line-height: 108%; margin-bottom: 0.1cm"><br/></p>
    <p style="line-height: 108%; margin-bottom: 0.1cm"><br/></p>
    
    {{-- Tableau des articles --}}
    <dl><dd>
        <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
            <tbody>
                <tr>
                    <td style="width: 8%;" class="table-header">QTE</td>
                    <td style="width: 40%;" class="table-header">DESIGNATION</td>
                    <td colspan="2" style="width: 26%;" class="table-header">PRIX UNIT</td>
                    <td style="width: 26%;" class="table-header">MONTANT</td>
                </tr>
            </tbody>
            @foreach(($facture->lignes ?? []) as $ligne)
                <tbody>
                    <tr>
                        @php
                            $quantite = $ligne->quantite ?? 0;
                            $typeUnite = \App\Support\DocumentUnitFormatter::type($ligne);
                            $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                            $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                            $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                        @endphp
                        <td style="width: 8%;" class="table-cell">
                            <p align="center">
                                <b>{{ number_format($quantite, 0, ',', ' ') }}</b>
                                <span style="font-size: 7pt; color: #64748b;">
                                    {{ $uniteAffichage }}
                                </span>
                                @if($quantitePieces)
                                    <br/><span style="font-size: 6pt; color: #94a3b8;">
                                        {{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}
                                    </span>
                                @endif
                            </p>
                        </td>
                        <td style="width: 40%;" class="table-cell">
                            <p style="margin-bottom: 0.05cm" class="article-name">
                                {{ $ligne->nom ?? $ligne->article->nom ?? 'Article' }}
                            </p>
                            @if($ligne->description)
                                <p class="article-description">
                                    {{ $ligne->description }}
                                </p>
                            @endif
                        </td>
                        <td colspan="2" style="width: 26%;" class="table-cell">
                            <p align="right">
                                <b>{{ \App\Support\NumberDisplay::format($ligne->prix_vente_ht, 2, ',', ' ') }} FCFA</b>
                            </p>
                        </td>
                        <td style="width: 26%;" class="table-cell">
                            <p align="right">
                                <b>{{ \App\Support\NumberDisplay::format($ligne->total_ligne_ttc ?? ($ligne->quantite * $ligne->prix_vente_ht * (1 + ($ligne->taux_tva ?? 0) / 100)), 2, ',', ' ') }} FCFA</b>
                            </p>
                        </td>
                    </tr>
                </tbody>
            @endforeach
            <tbody>
                <tr>
                    <td style="width: 8%; background: transparent; border-top: 1.50pt solid #125b57; border-bottom: none; border-left: none; border-right: none; padding: 0cm">
                        <p align="center">&nbsp;</p>
                    </td>
                    <td style="width: 40%; background: transparent; border-top: 1.50pt solid #125b57; border-bottom: none; border-left: none; border-right: 1.50pt solid #125b57; padding: 0cm">
                        <p>&nbsp;</p>
                    </td>
                    <td colspan="2" style="width: 26%;" class="montant-ht">
                        <p><b>MONTANT HT</b></p>
                    </td>
                    <td style="width: 26%;" class="montant-ht">
                        <p align="right">
                            <b>{{ \App\Support\NumberDisplay::format($facture->montant_ht ?? $facture->total_ht ?? 0, 2, ',', ' ') }} FCFA</b>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="width: 8%; valign: bottom; background: transparent; border: none; padding: 0cm">
                        <p style="margin-bottom: 0.05cm"><br/></p>
                        <p>&nbsp;</p>
                    </td>
                    <td style="width: 40%; valign: bottom; background: transparent; border-top: none; border-bottom: none; border-left: none; border-right: 1.50pt solid #125b57; padding: 0cm">
                        <p>&nbsp;</p>
                    </td>
                    <td style="width: 13%;" class="tva-row">
                        <p><b>TVA</b></p>
                    </td>
                    <td style="width: 13%;" class="tva-row">
                        <p><b>{{ number_format(($facture->montant_tva ?? 0) / ($facture->montant_ht ?? 1) * 100, 0) }}%</b></p>
                    </td>
                    <td style="width: 26%;" class="tva-row">
                        <p align="right">
                            <b>{{ \App\Support\NumberDisplay::format($facture->montant_tva ?? 0, 2, ',', ' ') }} FCFA</b>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="width: 8%; valign: bottom; background: #ffffff; border: none; padding: 0cm">
                        <p><br/></p>
                    </td>
                    <td style="width: 40%; valign: bottom; background: #ffffff; border-top: none; border-bottom: none; border-left: none; border-right: 1.50pt solid #125b57; padding: 0cm">
                        <p>&nbsp;</p>
                    </td>
                    <td colspan="2" style="width: 26%;" class="total-ttc">
                        <p class="total-ttc-label">TOTAL TTC</p>
                    </td>
                    <td style="width: 26%;" class="total-ttc">
                        <p align="right" class="total-ttc-amount">
                            {{ \App\Support\NumberDisplay::format($facture->montant_ttc ?? $facture->total_ttc ?? 0, 2, ',', ' ') }} FCFA
                        </p>
                    </td>
                </tr>
                <tr>
                    <td colspan="5" style="background: #ffffff; border: none; padding: 0.1cm 0cm; font-size: 7pt; color: #125b57;">
                        <p style="margin: 0;"><strong>Montant en lettres :</strong> {{ montant_en_lettres($facture->montant_ttc ?? $facture->total_ttc ?? 0) }}</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </dd></dl>
    
    <p style="line-height: 108%; margin-bottom: 0.15cm"><br/></p>
    <p style="line-height: 108%; margin-bottom: 0.15cm"><br/></p>
    
    {{-- Conditions et Footer --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr>
            <td style="width: 50%; background: transparent; border: none; padding: 0.1cm">
                <p style="line-height: 108%; margin-bottom: 0.05cm" class="conditions-label">
                    Conditions et modalités de paiement
                </p>
                <p style="line-height: 108%; margin-bottom: 0.05cm" class="client-info">
                    <b>Le paiement est dû dans 30 jours</b>
                </p>
            </td>
            <td style="width: 50%; background: transparent; border: none; padding: 0.1cm">
                <p align="center" style="line-height: 108%; margin-bottom: 0.05cm" class="footer-info">
                    <b>Tele: {{ $entreprise->tel_1 ?? '00005-06-06-06' }} | fax : {{ $entreprise->fax ?? '0000-00-00-00' }}</b>
                </p>
                <p align="center" style="line-height: 108%; margin-bottom: 0.05cm" class="footer-info">
                    <b>Iban : {{ $entreprise->banque_iban ?? 'fr15 1265 9574' }} | swift/bic : {{ $entreprise->banque_swift ?? 'xxxxxxxxxxxx' }}</b>
                </p>
                <p align="center" style="line-height: 108%; margin-bottom: 0.05cm" class="footer-info" style="color: #125b57;">
                    <b>Merci de votre confiance</b>
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
