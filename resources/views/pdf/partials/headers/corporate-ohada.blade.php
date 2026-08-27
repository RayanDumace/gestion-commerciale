{{-- Corporate OHADA - registre institutionnel vert et or --}}
@php require resource_path('views/pdf/partials/headers/_data.php'); @endphp

<div style="width:100%; margin:3px 0 13px; font-family:DejaVu Sans,sans-serif; border-top:6px solid #181818; border-bottom:2px solid #666666;">
    <table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
            <td style="width:18%; vertical-align:middle; padding:11px; background-color:#f1f1f1; text-align:center;">
                <div style="width:62px; height:62px; margin:0 auto; border:2px solid #666666; background-color:#ffffff; text-align:center; line-height:62px; color:#333333; font-size:8px; font-weight:800;">
                    @if($logoPath)<img src="{{ $logoPath }}" alt="Logo" style="display:block; width:100%; height:100%; object-fit:contain; padding:5px;">@else EMBLÈME @endif
                </div>
            </td>
            <td style="width:50%; vertical-align:middle; padding:11px 14px; background-color:#ffffff;">
                <div style="font-size:6.5px; font-weight:800; color:#555555; letter-spacing:1.5px; text-transform:uppercase;">Identification de l'entité</div>
                <div style="margin-top:4px; color:#111111; font-size:16px; line-height:1.15; font-weight:800; text-transform:uppercase;">{{ $entreprise->nom ?? 'NOM ENTREPRISE' }}</div>
                @if($entreprise && $entreprise->activite)<div style="margin-top:5px; color:#555555; font-size:7.5px; line-height:1.35;">{{ $entreprise->activite }}</div>@endif
                @if($entreprise && $entreprise->nom_court)<div style="margin-top:4px; color:#333333; font-size:7px; font-weight:800;">{{ $entreprise->nom_court }}</div>@endif
            </td>
            <td style="width:32%; vertical-align:middle; padding:12px 14px; background-color:#181818; color:#ffffff;">
                <div style="font-size:6px; color:#dddddd; letter-spacing:1.2px; text-transform:uppercase;">Document officiel</div>
                <div style="margin-top:4px; font-size:14px; line-height:1.15; font-weight:800; text-transform:uppercase;">{{ $document_title ?? 'FACTURE' }}</div>
                <table cellpadding="0" cellspacing="0" style="width:100%; margin-top:8px; border-collapse:collapse; font-size:7px; color:#dedede;">
                    <tr><td style="padding:2px 0;">Référence</td><td style="padding:2px 0; text-align:right; color:#ffffff; font-weight:700;">{{ $codeDocument }}</td></tr>
                    <tr><td style="padding:2px 0;">Émission</td><td style="padding:2px 0; text-align:right; color:#ffffff; font-weight:700;">{{ $dateDoc->format('d/m/Y') }}</td></tr>
                    @if($statutDocument)<tr><td style="padding:2px 0;">Statut</td><td style="padding:2px 0; text-align:right; color:#dddddd; font-weight:700;">{{ $statutDocument }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    @if($hasLegalInformation)
        <table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; table-layout:fixed; background-color:#f5f5f5; border-top:1px solid #cccccc;">
            <tr>
                <td style="width:19%; padding:7px 10px; background-color:#666666; color:#111111; font-size:6.5px; font-weight:800; letter-spacing:0.6px; text-transform:uppercase;">Registre légal OHADA</td>
                @if($entreprise->siret)<td style="padding:7px 9px; border-right:1px solid #cccccc; font-size:7px; color:#444444;"><strong style="color:#181818;">RCCM</strong><br>{{ $entreprise->siret }}</td>@endif
                @if($entreprise->num_contribuable)<td style="padding:7px 9px; border-right:1px solid #cccccc; font-size:7px; color:#444444;"><strong style="color:#181818;">NIF</strong><br>{{ $entreprise->num_contribuable }}</td>@endif
                @if($entreprise->centre_rattachement)<td style="padding:7px 9px; font-size:7px; color:#444444;"><strong style="color:#181818;">CENTRE FISCAL</strong><br>{{ $entreprise->centre_rattachement }}</td>@endif
            </tr>
        </table>
    @endif

    @if($hasContactInformation)
        <div style="padding:6px 10px; background-color:#ffffff; color:#555555; font-size:6.8px; line-height:1.4; text-align:center;">
            @if($entreprise->adresse){{ $entreprise->adresse }}@endif @if($entreprise->bp) | BP {{ $entreprise->bp }}@endif
            @if($telephones) &nbsp; | &nbsp; {{ $telephones }}@endif @if($entreprise->fax) | Fax {{ $entreprise->fax }}@endif
            @if($entreprise->email) &nbsp; | &nbsp; {{ $entreprise->email }}@endif @if($entreprise->site_web) &nbsp; | &nbsp; {{ $entreprise->site_web }}@endif
        </div>
    @endif
</div>
