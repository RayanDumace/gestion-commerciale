{{-- En-tête classique - version compacte et professionnelle --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();

    if (isset($document)) {
        if (isset($document->date_facture)) {
            $dateDoc = is_string($document->date_facture) ? \Carbon\Carbon::parse($document->date_facture) : $document->date_facture;
        } elseif (isset($document->date_avoir)) {
            $dateDoc = is_string($document->date_avoir) ? \Carbon\Carbon::parse($document->date_avoir) : $document->date_avoir;
        } elseif (isset($document->date_bon_commande)) {
            $dateDoc = is_string($document->date_bon_commande) ? \Carbon\Carbon::parse($document->date_bon_commande) : $document->date_bon_commande;
        } else {
            $dateDoc = \Carbon\Carbon::now();
        }
    } else {
        $dateDoc = \Carbon\Carbon::now();
    }

    $codeDocument = isset($document) && isset($document->code_facture) ? $document->code_facture :
        (isset($document) && isset($document->code_avoir) ? $document->code_avoir :
        (isset($document) && isset($document->code_bon_commande) ? $document->code_bon_commande :
        (isset($document_code) ? $document_code : ($code_document ?? 'N/A'))));

    $statutDocument = isset($document) && isset($document->statut) ? strtoupper($document->statut) : null;

    $logoPath = null;
    foreach ([
        public_path('images/logo/logo-entreprise.jpg'),
        public_path('images/logo/logo-entreprise.png'),
        public_path('storage/logo/logo_entreprise.png'),
        public_path('images/logo/logo.png'),
    ] as $candidate) {
        if (file_exists($candidate)) {
            $logoPath = $candidate;
            break;
        }
    }

    $telephones = $entreprise
        ? implode(' / ', array_filter([$entreprise->tel_1, $entreprise->tel_2]))
        : '';
@endphp

<div style="width: 100%; margin: 4px 0 7px; box-sizing: border-box; font-family: DejaVu Sans, sans-serif;">
    <div style="border-top: 4px solid #111111; border-right: 1px solid #d4d4d4; border-bottom: 1px solid #d4d4d4; border-left: 1px solid #d4d4d4; background-color: #ffffff; border-radius: 7px 7px 0 0; overflow: hidden;">
        <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; table-layout: fixed;">
            <tr>
                {{-- Identité de l'entreprise --}}
                <td style="width: 59%; vertical-align: middle; padding: 10px 12px;">
                    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; table-layout: fixed;">
                        <tr>
                            <td style="width: 68px; vertical-align: middle; padding-right: 11px;">
                                <div style="width: 62px; height: 62px; border: 1px solid #b8b8b8; background-color: #f3f3f3; border-radius: 8px; overflow: hidden; text-align: center; color: #111111; font-size: 10px; font-weight: 800; line-height: 62px;">
                                    @if($logoPath)
                                        <img src="{{ $logoPath }}" alt="Logo" style="display: block; width: 100%; height: 100%; object-fit: contain; padding: 4px;">
                                    @else
                                        LOGO
                                    @endif
                                </div>
                            </td>
                            <td style="vertical-align: middle; padding-right: 8px;">
                                <div style="font-size: 17px; line-height: 1.15; font-weight: 800; color: #111111; letter-spacing: -0.25px; word-wrap: break-word;">
                                    {{ $entreprise->nom ?? 'NOM ENTREPRISE' }}
                                </div>

                                @if($entreprise && $entreprise->nom_court)
                                    <div style="display: inline-block; margin-top: 4px; padding: 2px 6px; background-color: #f3f3f3; color: #222222; font-size: 7.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px;">
                                        {{ $entreprise->nom_court }}
                                    </div>
                                @endif

                                @if($entreprise && $entreprise->activite)
                                    <div style="margin-top: 5px; color: #525252; font-size: 8.5px; line-height: 1.35; font-weight: 600; word-wrap: break-word;">
                                        {{ $entreprise->activite }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>

                {{-- Informations légales --}}
                <td style="width: 41%; vertical-align: middle; padding: 9px 11px; background-color: #f7f7f7; border-left: 1px solid #d9d9d9;">
                    <div style="margin-bottom: 5px; color: #222222; font-size: 7px; line-height: 1; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px;">
                        Informations légales
                    </div>

                    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; table-layout: fixed;">
                        @if($entreprise && $entreprise->siret)
                            <tr>
                                <td style="width: 34%; padding: 2px 5px 2px 0; color: #666666; font-size: 7.5px; font-weight: 700; text-transform: uppercase;">RCCM</td>
                                <td style="padding: 2px 0; color: #222222; font-size: 8px; font-weight: 700; word-wrap: break-word;">{{ $entreprise->siret }}</td>
                            </tr>
                        @endif
                        @if($entreprise && $entreprise->num_contribuable)
                            <tr>
                                <td style="width: 34%; padding: 2px 5px 2px 0; color: #666666; font-size: 7.5px; font-weight: 700; text-transform: uppercase;">NIF</td>
                                <td style="padding: 2px 0; color: #222222; font-size: 8px; font-weight: 700; word-wrap: break-word;">{{ $entreprise->num_contribuable }}</td>
                            </tr>
                        @endif
                        @if($entreprise && $entreprise->centre_rattachement)
                            <tr>
                                <td style="width: 34%; padding: 2px 5px 2px 0; color: #666666; font-size: 7.5px; font-weight: 700; text-transform: uppercase;">Centre fiscal</td>
                                <td style="padding: 2px 0; color: #222222; font-size: 8px; font-weight: 700; word-wrap: break-word;">{{ $entreprise->centre_rattachement }}</td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        {{-- Coordonnées sur une ligne, sans blocs vides --}}
        @if($entreprise && ($entreprise->adresse || $entreprise->bp || $telephones || $entreprise->fax || $entreprise->email || $entreprise->site_web))
            <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; table-layout: fixed; border-top: 1px solid #d9d9d9; background-color: #fafafa;">
                <tr>
                    @if($entreprise->adresse || $entreprise->bp)
                        <td style="vertical-align: middle; padding: 6px 9px; border-right: 1px solid #d9d9d9;">
                            <div style="margin-bottom: 2px; color: #111111; font-size: 6.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px;">Adresse</div>
                            <div style="color: #444444; font-size: 7.5px; line-height: 1.3; word-wrap: break-word;">
                                {{ $entreprise->adresse }}
                                @if($entreprise->bp)
                                    @if($entreprise->adresse) | @endif BP {{ $entreprise->bp }}
                                @endif
                            </div>
                        </td>
                    @endif

                    @if($telephones || $entreprise->fax)
                        <td style="vertical-align: middle; padding: 6px 9px; border-right: 1px solid #d9d9d9;">
                            <div style="margin-bottom: 2px; color: #111111; font-size: 6.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px;">Téléphone</div>
                            <div style="color: #444444; font-size: 7.5px; line-height: 1.3; word-wrap: break-word;">
                                {{ $telephones }}
                                @if($entreprise->fax)
                                    @if($telephones) | @endif Fax : {{ $entreprise->fax }}
                                @endif
                            </div>
                        </td>
                    @endif

                    @if($entreprise->email)
                        <td style="vertical-align: middle; padding: 6px 9px; border-right: 1px solid #d9d9d9;">
                            <div style="margin-bottom: 2px; color: #111111; font-size: 6.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px;">E-mail</div>
                            <div style="color: #444444; font-size: 7.5px; line-height: 1.3; word-wrap: break-word;">{{ $entreprise->email }}</div>
                        </td>
                    @endif

                    @if($entreprise->site_web)
                        <td style="vertical-align: middle; padding: 6px 9px;">
                            <div style="margin-bottom: 2px; color: #111111; font-size: 6.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px;">Site web</div>
                            <div style="color: #444444; font-size: 7.5px; line-height: 1.3; word-wrap: break-word;">{{ $entreprise->site_web }}</div>
                        </td>
                    @endif
                </tr>
            </table>
        @endif
    </div>

    {{-- Identification du document --}}
    <div style="background-color: #111111; border-radius: 0 0 7px 7px; padding: 6px 10px;">
        <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; table-layout: auto;">
            <tr>
                <td style="vertical-align: middle; padding-right: 10px; white-space: nowrap;">
                    <span style="color: #ffffff !important; font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px;">
                        {{ $document_title ?? 'FACTURE' }}
                    </span>
                </td>
                <td style="vertical-align: middle; padding-right: 10px; color: #d4d4d4 !important; font-size: 8.5px; white-space: nowrap;">
                    N° <strong style="color: #ffffff !important;">{{ $codeDocument }}</strong>
                </td>
                @if($statutDocument)
                    <td style="vertical-align: middle; padding-right: 10px; color: #d4d4d4 !important; font-size: 8.5px; white-space: nowrap;">
                        Statut <strong style="color: #ffffff !important;">{{ $statutDocument }}</strong>
                    </td>
                @endif
                <td style="vertical-align: middle; text-align: right; color: #d4d4d4 !important; font-size: 8.5px; white-space: nowrap;">
                    Date <strong style="color: #ffffff !important;">{{ $dateDoc->format('d/m/Y') }}</strong>
                </td>
            </tr>
        </table>
    </div>
</div>
