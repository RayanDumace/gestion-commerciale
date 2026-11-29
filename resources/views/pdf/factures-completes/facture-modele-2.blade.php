<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture - {{ $facture->code_facture }}</title>
    <style type="text/css">
        @page { 
            size: 21.59cm 27.94cm; 
            margin: 1cm;
        }
        
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7pt;
            color: #000000;
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }
        
        p {
            text-align: left;
            orphans: 2;
            widows: 2;
            margin-bottom: 0.1cm;
        }
        
        table {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
        }
        
        td {
            padding: 4px;
            font-size: 7pt;
        }
        
        .header-logo {
            text-align: center;
            margin-bottom: 0.2cm;
        }
        
        .header-logo img {
            width: 80px;
            height: 60px;
            float: left;
            margin-right: 8px;
        }
        
        .facture-header {
            margin-bottom: 0.2cm;
        }
        
        .date-info {
            font-size: 8pt;
            font-style: italic;
        }
        
        .facture-numero {
            text-align: center;
            text-transform: uppercase;
            color: #365f91;
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: normal;
            margin: 0.1cm 0;
        }
        
        .separator {
            border-bottom: 1px solid #8db3e2;
            margin: 0.2cm 0;
        }
        
        .destinataire-label {
            font-size: 8pt;
            font-style: italic;
            color: #000000;
        }
        
        .entreprise-info {
            font-size: 7.5pt;
            font-style: italic;
        }
        
        .table-header {
            background: #548dd4;
            color: #ffffff;
            border: 1px solid #8db3e2;
            padding: 4px;
            text-align: center;
            font-size: 7.5pt;
        }
        
        .table-cell {
            border: 1px solid #8db3e2;
            padding: 4px;
            background: transparent;
            font-size: 7pt;
        }
        
        .totals-section {
            text-align: right;
            margin-top: 0.2cm;
        }
        
        .total-label {
            color: #4f81bd;
            font-size: 8pt;
            letter-spacing: 1.0pt;
        }
        
        .total-ttc-label {
            color: #4f81bd;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 1.0pt;
        }
        
        .total-value {
            text-align: right;
            font-size: 8pt;
        }
        
        .total-ttc-value {
            text-align: right;
            font-size: 9pt;
            font-weight: bold;
        }
        
        .tva-note {
            text-align: center;
            font-style: italic;
            font-size: 7.5pt;
            color: #000000;
            margin-top: 0.1cm;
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
    <center>
        <table style="width: 100%; max-width: 100%;" cellpadding="4" cellspacing="0">
            {{-- Header avec logo --}}
            <tr>
                <td colspan="16" style="background: #ffffff; border: none; padding: 0cm">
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
                        <div style="clear: both;"></div>
                    </div>
                </td>
            </tr>
            
            {{-- Date et numéro de facture --}}
            <tr>
                <td colspan="3" style="background: #ffffff; border: none; padding: 0cm">
                    <p align="left" style="margin-bottom: 0.05cm" class="date-info">
                        Date de facture: {{ $facture->date_facture ? $facture->date_facture->format('d/m/Y') : '[Date]' }}
                    </p>
                    <p align="left" style="margin-bottom: 0.05cm" class="date-info">
                        <b>Échéance: {{ $facture->date_echeance ? $facture->date_echeance->format('d/m/Y') : '[Date]' }}</b>
                    </p>
                </td>
                <td colspan="11" style="background: #ffffff; border: none; padding: 0cm">
                    <p align="center" style="letter-spacing: 0.2pt" class="facture-numero">
                        Facture № {{ $facture->code_facture }}
                    </p>
                </td>
            </tr>
            
            {{-- Séparateur --}}
            <tr>
                <td colspan="9" style="background: #ffffff; border-top: none; border-bottom: 1px solid #8db3e2; border-left: none; border-right: none; padding: 0cm">
                    <p style="margin-top: 0.2cm"><br/></p>
                </td>
                <td style="background: #ffffff; border-top: none; border-bottom: 1px solid #8db3e2; border-left: none; border-right: none; padding: 0cm">
                    <p align="left" style="margin-top: 0.2cm"><br/></p>
                </td>
                <td colspan="4" style="background: #ffffff; border-top: none; border-bottom: 1px solid #8db3e2; border-left: none; border-right: none; padding: 0cm">
                    <p align="left" style="margin-top: 0.2cm; margin-bottom: 0.05cm"><br/></p>
                    <p align="left" style="margin-top: 0.2cm" class="destinataire-label">
                        DESTINATAIRE:
                    </p>
                </td>
            </tr>
            
            {{-- Notes d'impression --}}
            @if($facture->commentaire_impression)
                <tr>
                    <td colspan="14" style="background: #f0f8ff; border: 1px solid #8db3e2; padding: 0.15cm;">
                        <p style="margin: 0; font-size: 7.5pt; line-height: 1.3;">
                            {!! $facture->commentaire_impression !!}
                        </p>
                    </td>
                </tr>
            @endif

            {{-- Informations entreprise, banque et client --}}
            <tr valign="top">
                <td colspan="2" style="width: 30%; background: #ffffff; border-top: 1px solid #8db3e2; border-bottom: none; border-left: none; border-right: none; padding: 0cm" class="entreprise-info">
                    <p style="margin-bottom: 0.05cm"><br/></p>
                    <p style="margin-bottom: 0.05cm">
                        <b>{{ $entreprise->nom ?? '[Nom de l\'entreprise]' }}</b>
                    </p>
                    <p>
                        {{ $entreprise->adresse ?? '[Adresse]' }}<br/>
                        @if($entreprise->siret)
                            SIRET: {{ $entreprise->siret }}<br/>
                        @else
                            SIRET: [SIRET]<br/>
                        @endif
                        @if($entreprise->tel_1)
                            Tél: {{ $entreprise->tel_1 }}<br/>
                        @else
                            Tél: [Téléphone]<br/>
                        @endif
                    </p>
                </td>
                <td colspan="7" style="width: 30%; background: #ffffff; border-top: 1px solid #8db3e2; border-bottom: none; border-left: none; border-right: none; padding: 0cm" class="entreprise-info">
                    <p align="left" style="margin-bottom: 0.05cm"><br/></p>
                    <p align="left" style="margin-bottom: 0.05cm">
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
                <td style="width: 5%; background: #ffffff; border-top: 1px solid #8db3e2; border-bottom: none; border-left: none; border-right: none; padding: 0cm">
                    <p align="right"><br/></p>
                </td>
                <td colspan="4" style="width: 35%; background: #ffffff; border-top: 1px solid #8db3e2; border-bottom: none; border-left: none; border-right: none; padding: 0cm" class="entreprise-info">
                    <p align="left" style="margin-bottom: 0.05cm"><br/></p>
                    <p align="left" style="margin-bottom: 0.05cm">
                        <b>{{ $facture->client->nom ?? $facture->acheteur ?? '[Nom de l\'entreprise du client]' }}</b>
                    </p>
                    <p align="left">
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
            
            {{-- Espace --}}
            <tr valign="top">
                <td colspan="2" style="background: #ffffff; border: none; padding: 0cm">
                    <p><br/></p>
                </td>
                <td colspan="7" style="background: #ffffff; border: none; padding: 0cm">
                    <p align="left"><br/></p>
                </td>
                <td colspan="2" style="background: #ffffff; border: none; padding: 0cm">
                    <p align="right"><br/></p>
                </td>
                <td colspan="3" style="background: #ffffff; border: none; padding: 0cm">
                    <p align="left"><br/></p>
                </td>
            </tr>
            
            {{-- En-tête du tableau --}}
            <tr>
                <td colspan="4" style="width: 30%;" class="table-header">
                    <p align="center">DÉSIGNATION</p>
                </td>
                <td colspan="2" style="width: 12%;" class="table-header">
                    <p align="center">QUANTITÉ</p>
                </td>
                <td colspan="2" style="width: 12%;" class="table-header">
                    <p align="center">PRIX</p>
                </td>
                <td colspan="4" style="width: 18%;" class="table-header">
                    <p align="center">TOTAL</p>
                </td>
                <td colspan="3" style="width: 18%;" class="table-header">
                    <p align="center">TVA</p>
                </td>
            </tr>
            
            {{-- Lignes d'articles --}}
            @foreach(($facture->lignes ?? []) as $ligne)
                <tr>
                    <td colspan="4" style="width: 30%;" class="table-cell">
                        <p style="margin-top: 0.1cm">
                            <strong>{{ $ligne->nom ?? $ligne->article->nom ?? 'Article' }}</strong><br/>
                            @if($ligne->description)
                                <span style="font-size: 6.5pt;">{{ $ligne->description }}</span>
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
                    <td colspan="2" style="width: 12%;" class="table-cell">
                        <p align="center" style="margin-top: 0.1cm">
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
                    <td colspan="2" style="width: 12%;" class="table-cell">
                        <p align="center" style="margin-top: 0.1cm">
                            {{ \App\Support\NumberDisplay::format($ligne->prix_vente_ht, 2, ',', ' ') }} FCFA
                        </p>
                    </td>
                    <td colspan="4" style="width: 18%;" class="table-cell">
                        <p align="center" style="margin-top: 0.1cm">
                            {{ \App\Support\NumberDisplay::format($ligne->total_ligne_ttc ?? ($ligne->quantite * $ligne->prix_vente_ht * (1 + ($ligne->taux_tva ?? 0) / 100)), 2, ',', ' ') }} FCFA
                        </p>
                    </td>
                    <td colspan="3" style="width: 18%;" class="table-cell">
                        <p align="center" style="margin-top: 0.1cm">
                            {{ \App\Support\NumberDisplay::format($ligne->taux_tva ?? 0, 2, ',', ' ') }}%
                        </p>
                    </td>
                </tr>
            @endforeach
            
            {{-- Espace --}}
            <tr>
                <td colspan="13" style="background: transparent; border: none; padding: 0cm">
                    <p style="margin-top: 0.05cm"><br/></p>
                </td>
            </tr>
            
            {{-- Totaux --}}
            <tr>
                <td colspan="7" style="background: transparent; border: none; padding: 0cm">
                    <p><br/></p>
                </td>
                <td colspan="5" style="background: transparent; border: none; padding: 0cm">
                    <p align="right" style="letter-spacing: 1.0pt" class="total-label">
                        TOTAL
                    </p>
                </td>
                <td colspan="2" style="background: transparent; border: none; padding: 0cm">
                    <p align="right" class="total-value">
                        {{ \App\Support\NumberDisplay::format($facture->montant_ht ?? $facture->total_ht ?? 0, 2, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
            
            <tr>
                <td colspan="7" style="background: transparent; border: none; padding: 0cm">
                    <p><br/></p>
                </td>
                <td colspan="5" style="background: transparent; border: none; padding: 0cm">
                    <p align="right" style="letter-spacing: 1.0pt" class="total-label">
                        TVA
                    </p>
                </td>
                <td colspan="2" style="background: transparent; border: none; padding: 0cm">
                    <p align="right" class="total-value">
                        {{ \App\Support\NumberDisplay::format($facture->montant_tva ?? 0, 2, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
            
            <tr>
                <td colspan="4" style="background: transparent; border: none; padding: 0cm">
                    <p><br/></p>
                </td>
                <td colspan="7" style="background: transparent; border: none; padding: 0cm">
                    <p align="right" style="letter-spacing: 1.0pt" class="total-ttc-label">
                        Total TTC
                    </p>
                </td>
                <td colspan="2" style="background: transparent; border: none; padding: 0cm">
                    <p align="right" class="total-ttc-value">
                        {{ \App\Support\NumberDisplay::format($facture->montant_ttc ?? $facture->total_ttc ?? 0, 2, ',', ' ') }} FCFA
                    </p>
                </td>
            </tr>
            <tr>
                <td colspan="14" style="background: transparent; border: none; padding: 0.05cm 0cm; font-size: 7pt; color: #4f81bd;">
                    <p style="margin: 0;"><strong>Montant en lettres :</strong> {{ montant_en_lettres($facture->montant_ttc ?? $facture->total_ttc ?? 0) }}</p>
                </td>
            </tr>
            
            {{-- Note TVA --}}
            <tr valign="top">
                <td colspan="14" style="background: #ffffff; border: none; padding: 0cm">
                    <p align="center" style="margin-top: 0.1cm; margin-bottom: 0.05cm"><br/></p>
                    <p align="center" style="margin-top: 0.1cm" class="tva-note">
                        @if(($facture->montant_tva ?? 0) == 0)
                            TVA non applicable, article 293B du code général des impôts
                        @endif
                    </p>
                </td>
            </tr>
        </table>
    </center>
</body>
</html>
