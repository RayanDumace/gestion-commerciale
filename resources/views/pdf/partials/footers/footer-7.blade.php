{{-- Footer 7 - Design minimal avec séparateurs --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="border-top: 1px solid #e5e7eb; margin-top: 30px; padding: 15px 10px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 7px;">
        <tr>
            <td style="width: 33%; vertical-align: top; padding-right: 15px; border-right: 1px solid #e5e7eb;">
                <div style="color: #64748b; line-height: 1.5;">
                    <div style="font-weight: 700; color: #1e293b; margin-bottom: 5px; font-size: 8px;">Contact</div>
                    @if($entreprise && $entreprise->tel_1)
                        <div style="margin-bottom: 2px; color: #64748b;">{{ $entreprise->tel_1 }}</div>
                    @endif
                    @if($entreprise && $entreprise->email)
                        <div style="color: #64748b;">{{ $entreprise->email }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 33%; vertical-align: top; padding: 0 15px; border-right: 1px solid #e5e7eb;">
                <div style="color: #64748b; line-height: 1.5;">
                    <div style="font-weight: 700; color: #1e293b; margin-bottom: 5px; font-size: 8px;">Adresse</div>
                    @if($entreprise && $entreprise->adresse)
                        <div style="color: #64748b;">{{ $entreprise->adresse }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 34%; vertical-align: top; padding-left: 15px;">
                <div style="color: #64748b; line-height: 1.5;">
                    <div style="font-weight: 700; color: #1e293b; margin-bottom: 5px; font-size: 8px;">Légal</div>
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 2px; color: #64748b;">NIF: {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 2px; color: #64748b;">RCCM: {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="color: #64748b;">Centre: {{ $entreprise->centre_rattachement }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
    <div style="text-align: center; margin-top: 12px; padding-top: 12px; border-top: 1px solid #e5e7eb; font-size: 6px; color: #94a3b8;">
        © {{ date('Y') }} <strong style="color: #64748b;">ExcelTax Safe X-I</strong> · <a href="https://bizgroupsarl.com" style="color: #64748b; text-decoration: none;">bizgroupsarl.com</a>
    </div>
</div>

