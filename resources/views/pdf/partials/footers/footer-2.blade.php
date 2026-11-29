{{-- Footer 2 - Design minimal avec bordure --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="border-top: 3px solid #059669; margin-top: 30px; padding: 18px 15px; background: #f0fdf4;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 8px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div style="color: #1e293b; line-height: 1.6;">
                    <div style="font-weight: 700; color: #059669; margin-bottom: 6px; font-size: 9px;">{{ $entreprise->nom ?? 'ENTREPRISE' }}</div>
                    @if($entreprise && $entreprise->adresse)
                        <div style="margin-bottom: 3px; color: #475569;">{{ $entreprise->adresse }}</div>
                    @endif
                    @if($entreprise && $entreprise->tel_1)
                        <div style="margin-bottom: 3px; color: #475569;">Tél: {{ $entreprise->tel_1 }}@if($entreprise->tel_2) / {{ $entreprise->tel_2 }}@endif</div>
                    @endif
                    @if($entreprise && $entreprise->email)
                        <div style="color: #475569;">Email: {{ $entreprise->email }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 40%; vertical-align: top; text-align: right;">
                <div style="color: #64748b; line-height: 1.6;">
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 3px;"><strong style="color: #059669;">NIF:</strong> {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 3px;"><strong style="color: #059669;">RCCM:</strong> {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="margin-bottom: 8px;"><strong style="color: #059669;">Centre:</strong> {{ $entreprise->centre_rattachement }}</div>
                    @endif
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #a7f3d0; font-size: 7px;">
                        © {{ date('Y') }} <strong style="color: #059669;">Exceltax&nbsp; X-I</strong><br>Support : direction@bizgroupsarl.com
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

