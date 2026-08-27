{{-- Minimal - signature typographique monochrome --}}
@php require resource_path('views/pdf/partials/headers/_data.php'); @endphp

<div style="width:100%; margin:2px 0 13px; font-family:DejaVu Sans,sans-serif; color:#111111;">
    <table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; table-layout:fixed;">
        <tr>
            <td style="width:58%; vertical-align:top; padding:0 20px 12px 0;">
                <div style="font-size:6.5px; font-weight:700; letter-spacing:2.2px; text-transform:uppercase; color:#737373;">{{ $entreprise->nom_court ?? 'ENTREPRISE' }}</div>
                <div style="margin-top:5px; font-size:17px; line-height:1.15; font-weight:700; letter-spacing:-0.35px;">{{ $entreprise->nom ?? 'NOM ENTREPRISE' }}</div>
                @if($entreprise && $entreprise->activite)
                    <div style="margin-top:5px; max-width:85%; font-size:7.5px; line-height:1.4; color:#737373;">{{ $entreprise->activite }}</div>
                @endif
            </td>
            <td style="width:42%; vertical-align:top; text-align:right; padding-bottom:12px;">
                <div style="font-size:22px; line-height:1; font-weight:300; letter-spacing:-0.6px; text-transform:uppercase;">{{ $document_title ?? 'FACTURE' }}</div>
                <div style="margin-top:7px; font-size:7px; letter-spacing:0.7px; color:#525252;">{{ $codeDocument }} &nbsp; / &nbsp; {{ $dateDoc->format('d.m.Y') }}</div>
                @if($statutDocument)<div style="margin-top:4px; font-size:6px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">{{ $statutDocument }}</div>@endif
            </td>
        </tr>
    </table>
    <div style="height:1px; background-color:#111111;"></div>

    @if($hasContactInformation)
        <table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; table-layout:fixed; margin-top:7px;">
            <tr style="font-size:6.8px; line-height:1.4; color:#525252;">
                @if($entreprise->adresse || $entreprise->bp)<td style="vertical-align:top; padding-right:12px;">{{ $entreprise->adresse }}@if($entreprise->bp) | BP {{ $entreprise->bp }}@endif</td>@endif
                @if($telephones || $entreprise->fax)<td style="vertical-align:top; padding-right:12px;">{{ $telephones }}@if($entreprise->fax) | Fax {{ $entreprise->fax }}@endif</td>@endif
                @if($entreprise->email)<td style="vertical-align:top; padding-right:12px;">{{ $entreprise->email }}</td>@endif
                @if($entreprise->site_web)<td style="vertical-align:top; text-align:right;">{{ $entreprise->site_web }}</td>@endif
            </tr>
        </table>
    @endif
    @if($hasLegalInformation)
        <div style="margin-top:6px; font-size:6.2px; line-height:1.4; letter-spacing:0.25px; color:#737373; text-transform:uppercase;">
            @if($entreprise->siret)RCCM {{ $entreprise->siret }}@endif
            @if($entreprise->num_contribuable) &nbsp;&nbsp; NIF {{ $entreprise->num_contribuable }}@endif
            @if($entreprise->centre_rattachement) &nbsp;&nbsp; Centre fiscal {{ $entreprise->centre_rattachement }}@endif
        </div>
    @endif
</div>
