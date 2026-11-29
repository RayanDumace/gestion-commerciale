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
            color: #000000;
            font-size: 24pt;
            font-weight: bold;
        }
        
        .facture-info {
            color: #000000;
            font-size: 7.5pt;
        }
        
        .logo-placeholder {
            font-size: 28pt;
            font-weight: bold;
            color: #000000;
        }
        
        .entreprise-name {
            color: #000000;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .entreprise-info {
            color: #000000;
            font-size: 7.5pt;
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
        
        .objet-label {
            color: #000000;
            font-size: 7.5pt;
            font-weight: bold;
        }
        
        .table-header {
            background: #18201f;
            color: #ffffff;
            border: 1px solid #18201f;
            padding: 4px;
            text-align: center;
            font-size: 9pt;
            font-weight: bold;
        }
        
        .table-cell {
            background: #d8edeb;
            border: 1px solid #18201f;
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
            background: #d8edeb;
            border: 1px solid #18201f;
            padding: 4px;
        }
        
        .tva-row {
            background: #d8edeb;
            border: 1px solid #18201f;
            padding: 4px;
        }
        
        .total-ttc {
            background: #18201f;
            color: #ffffff;
            border: 1px solid #18201f;
            padding: 4px;
        }
        
        .total-ttc-label {
            font-size: 10pt;
            font-weight: bold;
        }
        
        .total-ttc-amount {
            font-size: 11pt;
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
    {{-- Header avec logo et titre --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr>
            <td style="width: 20%; background: transparent; border: none; padding: 0cm">
                <div style="text-align: center;">
                    @if(file_exists(public_path('images/logo/logo-entreprise.jpg')))
                        <img src="{{ public_path('images/logo/logo-entreprise.jpg') }}" alt="Logo" style="width: 80px; height: 80px;" />
                    @elseif(file_exists(public_path('images/logo/logo-entreprise.png')))
                        <img src="{{ public_path('images/logo/logo-entreprise.png') }}" alt="Logo" style="width: 80px; height: 80px;" />
                    @elseif(file_exists(public_path('storage/logo/logo_entreprise.png')))
                        <img src="{{ public_path('storage/logo/logo_entreprise.png') }}" alt="Logo" style="width: 80px; height: 80px;" />
                    @elseif(file_exists(public_path('images/logo/logo.png')))
                        <img src="{{ public_path('images/logo/logo.png') }}" alt="Logo" style="width: 80px; height: 80px;" />
                    @else
                        <p class="logo-placeholder">LOGO</p>
                    @endif
                </div>
            </td>
            <td style="width: 60%; background: transparent; border: none; padding: 0cm">
                <p align="center" style="margin-bottom: 0.1cm" class="facture-title">FACTURE</p>
                <p align="center" style="margin-bottom: 0.05cm" class="facture-info">
                    <b>N° de facture:</b> {{ $facture->code_facture }}
                </p>
                <p align="center" style="margin-bottom: 0.05cm" class="facture-info">
                    <b>Date:</b> {{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : '[Date]' }}
                </p>
                <p align="center" class="facture-info">
                    <b>Échéance:</b> {{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : '[Date]' }}
                </p>
            </td>
            <td style="width: 20%; background: transparent; border: none; padding: 0cm">
                <p align="right" style="margin-bottom: 0.05cm" class="entreprise-name">
                    {{ $entreprise->nom ?? '[Nom de l\'entreprise]' }}
                </p>
                <p align="right" style="margin-bottom: 0.05cm" class="entreprise-info">
                    {{ $entreprise->adresse ?? '[Adresse]' }}
                </p>
                <p align="right" style="margin-bottom: 0.05cm" class="entreprise-info">
                    @if($entreprise->tel_1)
                        Tél: {{ $entreprise->tel_1 }}
                    @else
                        Tél: [Téléphone]
                    @endif
                </p>
                <p align="right" class="entreprise-info">
                    @if($entreprise->email)
                        {{ $entreprise->email }}
                    @else
                        [Email]
                    @endif
                </p>
            </td>
        </tr>
    </table>
    
    <p style="margin-bottom: 0.1cm"><br/></p>
    
    {{-- Notes d'impression --}}
    @if($facture->commentaire_impression)
        <table style="width: 100%; max-width: 100%; margin-bottom: 0.2cm;" cellpadding="3" cellspacing="0">
            <tr>
                <td style="background: #e8f5f3; border: 1px solid #18201f; padding: 0.15cm;">
                    <p style="margin: 0; font-size: 7.5pt; line-height: 1.3;">
                        {!! $facture->commentaire_impression !!}
                    </p>
                </td>
            </tr>
        </table>
    @endif
    
    {{-- Client et Objet --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr valign="top">
            <td style="width: 50%; background: transparent; border: none; padding: 0cm">
                <p style="margin-bottom: 0.05cm" class="client-name">
                    Facturé à:
                </p>
                <p style="margin-bottom: 0.05cm" class="client-name">
                    {{ $facture->client->nom ?? $facture->acheteur ?? '[Nom du client]' }}
                </p>
                <p style="margin-bottom: 0.05cm" class="client-info">
                    @if($facture->client && $facture->client->adresse)
                        {{ $facture->client->adresse }}
                    @else
                        [Adresse du client]
                    @endif
                </p>
                <p class="client-info">
                    @if($facture->client && ($facture->client->siret ?? false))
                        SIRET: {{ $facture->client->siret }}
                    @else
                        SIRET: [SIRET]
                    @endif
                </p>
            </td>
            <td style="width: 50%; background: transparent; border: none; padding: 0cm">
                <p style="margin-bottom: 0.05cm" class="objet-label">
                    Objet:
                </p>
                <p class="client-info">
                    @if($facture->commentaire)
                        {{ $facture->commentaire }}
                    @else
                        Facturation des prestations
                    @endif
                </p>
            </td>
        </tr>
    </table>
    
    <p style="margin-bottom: 0.1cm"><br/></p>
    
    {{-- Tableau des articles --}}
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
                <td style="width: 8%; background: transparent; border-top: 1px solid #18201f; border-bottom: none; border-left: none; border-right: none; padding: 0cm">
                    <p align="center">&nbsp;</p>
                </td>
                <td style="width: 40%; background: transparent; border-top: 1px solid #18201f; border-bottom: none; border-left: none; border-right: 1px solid #18201f; padding: 0cm">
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
                <td style="width: 40%; valign: bottom; background: transparent; border-top: none; border-bottom: none; border-left: none; border-right: 1px solid #18201f; padding: 0cm">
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
                <td style="width: 8%; valign: bottom; background: #d8edeb; border: none; padding: 0cm">
                    <p><br/></p>
                </td>
                <td style="width: 40%; valign: bottom; background: #d8edeb; border-top: none; border-bottom: none; border-left: none; border-right: 1px solid #18201f; padding: 0cm">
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
                <td colspan="5" style="background: #d8edeb; border: none; padding: 0.1cm 0cm; font-size: 7pt; color: #18201f;">
                    <p style="margin: 0;"><strong>Montant en lettres :</strong> {{ montant_en_lettres($facture->montant_ttc ?? $facture->total_ttc ?? 0) }}</p>
                </td>
            </tr>
        </tbody>
    </table>
    
    <p style="margin-bottom: 0.1cm"><br/></p>
    <p style="margin-bottom: 0.1cm"><br/></p>
    
    {{-- Conditions et Footer --}}
    <table style="width: 100%; max-width: 100%;" cellpadding="3" cellspacing="0">
        <tr>
            <td style="width: 100%; background: transparent; border: none; padding: 0cm">
                <p style="margin-bottom: 0.05cm" class="conditions-label">
                    Conditions et modalités de paiement:
                </p>
                <p style="margin-bottom: 0.05cm" class="client-info">
                    <b>Le paiement est dû dans 30 jours</b>
                </p>
                <p align="center" style="margin-top: 0.1cm; margin-bottom: 0.05cm" class="footer-info">
                    <b>Nous apprécions votre clientèle.</b>
                </p>
                <p align="center" style="margin-bottom: 0.05cm" class="footer-info">
                    <i>Si vous avez des questions sur cette facture, n'hésitez pas à nous contacter.</i>
                </p>
                <p align="center" class="footer-info">
                    Numéro SIRET: {{ $entreprise->siret ?? '[SIRET]' }} | Code APE: {{ $entreprise->code_ape ?? '[APE]' }} | Numéro TVA Intracommunitaire: {{ $entreprise->num_tva ?? '[TVA]' }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
