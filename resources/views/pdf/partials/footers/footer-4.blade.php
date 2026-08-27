{{-- Footer 4 - Design moderne avec fond violet --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="background: #7c3aed; padding: 20px 15px; margin-top: 30px; border-top: 4px solid #a78bfa;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 8px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 20px;">
                <div style="font-weight: 700; color: #ffffff; margin-bottom: 8px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">
                    {{ $entreprise->nom ?? 'ENTREPRISE' }}
                </div>
                <div style="color: #ddd6fe; line-height: 1.6;">
                    @if($entreprise && $entreprise->adresse)
                        <div style="margin-bottom: 4px; color: #ddd6fe;">{{ $entreprise->adresse }}</div>
                    @endif
                    @if($entreprise && $entreprise->tel_1)
                        <div style="margin-bottom: 4px; color: #ddd6fe;">Tél: {{ $entreprise->tel_1 }}@if($entreprise->tel_2) / {{ $entreprise->tel_2 }}@endif</div>
                    @endif
                    @if($entreprise && $entreprise->email)
                        <div style="color: #ddd6fe;">Email: {{ $entreprise->email }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; text-align: right; padding-left: 20px; border-left: 2px solid #a78bfa;">
                <div style="color: #ddd6fe; line-height: 1.6;">
                    <div style="margin-bottom: 5px; color: #ffffff; font-weight: 700;">Informations légales</div>
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 3px; color: #ddd6fe;"><strong style="color: #ffffff;">NIF:</strong> {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 3px; color: #ddd6fe;"><strong style="color: #ffffff;">RCCM:</strong> {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="margin-bottom: 8px; color: #ddd6fe;"><strong style="color: #ffffff;">Centre:</strong> {{ $entreprise->centre_rattachement }}</div>
                    @endif
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #a78bfa; font-size: 7px; color: #c4b5fd;">
                        © {{ date('Y') }} <strong style="color: #ffffff;">ExcelTax Safe X-I</strong> · <a href="https://bizgroupsarl.com" style="color: #c4b5fd; text-decoration: none;">bizgroupsarl.com</a>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

