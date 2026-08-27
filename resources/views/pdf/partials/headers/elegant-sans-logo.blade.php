{{-- Élégant sans logo - papeterie ivoire et bordeaux --}}
@php require resource_path('views/pdf/partials/headers/_data.php'); @endphp

<div style="width:100%; margin:3px 0 13px; padding:5px; box-sizing:border-box; border:1px solid #777777; font-family:Georgia,DejaVu Serif,serif;">
    <div style="padding:13px 17px 10px; border:1px solid #d6d6d6; background-color:#ffffff; text-align:center;">
        <div style="font-size:7px; color:#222222; letter-spacing:3px; text-transform:uppercase;">{{ $entreprise->nom_court ?? 'MAISON' }}</div>
        <div style="margin-top:5px; font-size:21px; line-height:1.15; font-weight:700; color:#1c1c1c; letter-spacing:0.4px;">{{ $entreprise->nom ?? 'NOM ENTREPRISE' }}</div>
        @if($entreprise && $entreprise->activite)<div style="margin-top:4px; font-size:7.5px; font-style:italic; color:#666666;">{{ $entreprise->activite }}</div>@endif
        <table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; margin-top:10px; table-layout:fixed;">
            <tr>
                <td style="width:30%; vertical-align:middle;"><div style="height:1px; background-color:#777777;"></div></td>
                <td style="width:40%; vertical-align:middle; padding:0 12px; color:#222222; font-size:13px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px;">{{ $document_title ?? 'FACTURE' }}</td>
                <td style="width:30%; vertical-align:middle;"><div style="height:1px; background-color:#777777;"></div></td>
            </tr>
        </table>
        <div style="margin-top:6px; font-family:DejaVu Sans,sans-serif; font-size:7px; color:#555555;">N° {{ $codeDocument }} &nbsp; - &nbsp; {{ $dateDoc->format('d/m/Y') }}@if($statutDocument) &nbsp; - &nbsp; {{ $statutDocument }}@endif</div>
    </div>

    @if($hasContactInformation || $hasLegalInformation)
        <table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; table-layout:fixed; background-color:#1c1c1c; font-family:DejaVu Sans,sans-serif;">
            <tr>
                <td style="width:50%; vertical-align:top; padding:8px 12px; color:#f4f4f4; font-size:6.8px; line-height:1.45;">
                    @if($entreprise->adresse || $entreprise->bp)<div>{{ $entreprise->adresse }}@if($entreprise->bp) | BP {{ $entreprise->bp }}@endif</div>@endif
                    @if($telephones || $entreprise->fax)<div>{{ $telephones }}@if($entreprise->fax) | Fax {{ $entreprise->fax }}@endif</div>@endif
                    @if($entreprise->email)<div>{{ $entreprise->email }}</div>@endif
                    @if($entreprise->site_web)<div>{{ $entreprise->site_web }}</div>@endif
                </td>
                <td style="width:50%; vertical-align:top; padding:8px 12px; border-left:1px solid #777777; color:#dddddd; font-size:6.8px; line-height:1.45; text-align:right;">
                    @if($entreprise->siret)<div>RCCM &nbsp; {{ $entreprise->siret }}</div>@endif
                    @if($entreprise->num_contribuable)<div>NIF &nbsp; {{ $entreprise->num_contribuable }}</div>@endif
                    @if($entreprise->centre_rattachement)<div>Centre fiscal &nbsp; {{ $entreprise->centre_rattachement }}</div>@endif
                </td>
            </tr>
        </table>
    @endif
</div>
