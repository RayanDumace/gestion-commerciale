{{-- Footer 9 - Design épuré avec fond gris clair --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="background: #f8fafc; border-top: 3px solid #cbd5e1; margin-top: 30px; padding: 18px 15px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 8px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div style="color: #1e293b; line-height: 1.6;">
                    <div style="font-weight: 700; color: #0f172a; margin-bottom: 6px; font-size: 9px;">{{ $entreprise->nom ?? 'ENTREPRISE' }}</div>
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
                        <div style="margin-bottom: 3px;"><strong style="color: #0f172a;">NIF:</strong> {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 3px;"><strong style="color: #0f172a;">RCCM:</strong> {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="margin-bottom: 8px;"><strong style="color: #0f172a;">Centre:</strong> {{ $entreprise->centre_rattachement }}</div>
                    @endif
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #cbd5e1; font-size: 7px;">
                        © {{ date('Y') }} <strong style="color: #0f172a;">Exceltax&nbsp; X-I</strong><br>Support : direction@bizgroupsarl.com
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

