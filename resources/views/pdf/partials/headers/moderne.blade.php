{{-- En-tête moderne - composition contemporaine, compacte et complète --}}
@php require resource_path('views/pdf/partials/headers/_data.php'); @endphp

<div style="width: 100%; margin: 3px 0 11px; box-sizing: border-box; font-family: DejaVu Sans, sans-serif;">
    {{-- Composition principale asymétrique --}}
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; table-layout: fixed;">
        <tr>
            <td style="width: 5px; background-color: #222222;"></td>
            <td style="width: 43%; vertical-align: middle; padding: 12px 14px; background-color: #f7f7f7; border-top: 1px solid #d9d9d9; border-bottom: 1px solid #d9d9d9;">
                @if($entreprise && $entreprise->nom_court)
                    <div style="margin-bottom: 3px; color: #222222; font-size: 7px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.4px;">{{ $entreprise->nom_court }}</div>
                @endif
                <div style="color: #111111; font-size: 17px; line-height: 1.1; font-weight: 800; letter-spacing: -0.4px; word-wrap: break-word;">{{ $entreprise->nom ?? 'NOM ENTREPRISE' }}</div>
                @if($entreprise && $entreprise->activite)
                    <div style="margin-top: 5px; color: #666666; font-size: 7.5px; line-height: 1.35; font-weight: 500; word-wrap: break-word;">{{ $entreprise->activite }}</div>
                @endif
            </td>
            <td style="width: 20%; vertical-align: middle; padding: 8px 10px; background-color: #f0f0f0; border-top: 1px solid #c8c8c8; border-bottom: 1px solid #c8c8c8; text-align: center;">
                <div style="width: 62px; height: 62px; margin: 0 auto; overflow: hidden; border-radius: 14px; background-color: #ffffff; border: 2px solid #999999; color: #333333; font-size: 8px; font-weight: 800; line-height: 62px; text-align: center;">
                    @if($logoPath)
                        <img src="{{ $logoPath }}" alt="Logo" style="display: block; width: 100%; height: 100%; object-fit: contain; padding: 5px;">
                    @else
                        LOGO
                    @endif
                </div>
            </td>
            <td style="width: 37%; vertical-align: middle; padding: 12px 15px; background-color: #111111; text-align: left;">
                <div style="color: #bdbdbd; font-size: 6.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;">{{ $dateDoc->format('d.m.Y') }}</div>
                <div style="margin-top: 5px; color: #ffffff; font-size: 16px; line-height: 1.1; font-weight: 800; text-transform: uppercase; word-wrap: break-word;">{{ $document_title ?? 'FACTURE' }}</div>
                <div style="margin-top: 6px; padding-top: 5px; border-top: 1px solid #444444; color: #cccccc; font-size: 7.5px; line-height: 1.3;">Réf. <strong style="color: #ffffff;">{{ $codeDocument }}</strong></div>
                @if($statutDocument)
                    <div style="display: inline-block; margin-top: 4px; padding: 2px 5px; border-radius: 3px; background-color: #333333; color: #ffffff; font-size: 6.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;">{{ $statutDocument }}</div>
                @endif
            </td>
        </tr>
    </table>

    {{-- Identifiants légaux sous forme de repères --}}
    @if($hasLegalInformation)
        <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: separate; border-spacing: 5px 0; table-layout: fixed; margin-top: 7px;">
            <tr>
                @if($entreprise->siret)
                    <td style="vertical-align: top; padding: 7px 9px; background-color: #f0f0f0; border-left: 3px solid #222222;">
                        <div style="color: #222222; font-size: 6px; font-weight: 800; letter-spacing: 1px;">01 - RCCM</div>
                        <div style="margin-top: 3px; color: #1f1f1f; font-size: 8px; line-height: 1.2; font-weight: 700; word-wrap: break-word;">{{ $entreprise->siret }}</div>
                    </td>
                @endif
                @if($entreprise->num_contribuable)
                    <td style="vertical-align: top; padding: 7px 9px; background-color: #ffffff; border-left: 4px double #222222;">
                        <div style="color: #444444; font-size: 6px; font-weight: 800; letter-spacing: 1px;">02 - NIF</div>
                        <div style="margin-top: 3px; color: #333333; font-size: 8px; line-height: 1.2; font-weight: 700; word-wrap: break-word;">{{ $entreprise->num_contribuable }}</div>
                    </td>
                @endif
                @if($entreprise->centre_rattachement)
                    <td style="vertical-align: top; padding: 7px 9px; background-color: #f5f5f5; border-left: 2px dashed #333333;">
                        <div style="color: #555555; font-size: 6px; font-weight: 800; letter-spacing: 1px;">03 - CENTRE FISCAL</div>
                        <div style="margin-top: 3px; color: #333333; font-size: 8px; line-height: 1.2; font-weight: 700; word-wrap: break-word;">{{ $entreprise->centre_rattachement }}</div>
                    </td>
                @endif
            </tr>
        </table>
    @endif

    {{-- Coordonnées en ligne éditoriale légère --}}
    @if($hasContactInformation)
        <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 6px; border-top: 1px solid #d9d9d9; border-bottom: 1px solid #d9d9d9;">
            <tr>
                @if($entreprise->adresse || $entreprise->bp)
                    <td style="vertical-align: top; padding: 6px 8px 6px 0; color: #525252; font-size: 7px; line-height: 1.35; word-wrap: break-word;"><strong style="color: #111111;">LOCALISATION</strong><br>{{ $entreprise->adresse }}@if($entreprise->bp)@if($entreprise->adresse) | @endif BP {{ $entreprise->bp }}@endif</td>
                @endif
                @if($telephones || $entreprise->fax)
                    <td style="vertical-align: top; padding: 6px 8px; color: #525252; font-size: 7px; line-height: 1.35; word-wrap: break-word;"><strong style="color: #111111;">CONTACT</strong><br>{{ $telephones }}@if($entreprise->fax)@if($telephones) | @endif Fax {{ $entreprise->fax }}@endif</td>
                @endif
                @if($entreprise->email)
                    <td style="vertical-align: top; padding: 6px 8px; color: #525252; font-size: 7px; line-height: 1.35; word-wrap: break-word;"><strong style="color: #111111;">E-MAIL</strong><br>{{ $entreprise->email }}</td>
                @endif
                @if($entreprise->site_web)
                    <td style="vertical-align: top; padding: 6px 0 6px 8px; color: #525252; font-size: 7px; line-height: 1.35; word-wrap: break-word;"><strong style="color: #111111;">EN LIGNE</strong><br>{{ $entreprise->site_web }}</td>
                @endif
            </tr>
        </table>
    @endif
</div>
