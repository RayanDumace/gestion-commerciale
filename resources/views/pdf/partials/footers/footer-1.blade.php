{{-- Footer 1 - Design moderne avec barre bleue --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="background: #1e40af; padding: 20px 15px; margin-top: 30px; border-top: 4px solid #3b82f6;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 8px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 20px;">
                <div style="font-weight: 700; color: #ffffff; margin-bottom: 8px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">
                    {{ $entreprise->nom ?? 'ENTREPRISE' }}
                </div>
                <div style="color: #bfdbfe; line-height: 1.6;">
                    @if($entreprise && $entreprise->adresse)
                        <div style="margin-bottom: 4px; color: #bfdbfe;">{{ $entreprise->adresse }}</div>
                    @endif
                    @if($entreprise && $entreprise->tel_1)
                        <div style="margin-bottom: 4px; color: #bfdbfe;">Tél: {{ $entreprise->tel_1 }}@if($entreprise->tel_2) / {{ $entreprise->tel_2 }}@endif</div>
                    @endif
                    @if($entreprise && $entreprise->email)
                        <div style="margin-bottom: 4px; color: #bfdbfe;">Email: {{ $entreprise->email }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; text-align: right; padding-left: 20px; border-left: 2px solid #3b82f6;">
                <div style="color: #bfdbfe; line-height: 1.6;">
                    <div style="margin-bottom: 5px; color: #ffffff; font-weight: 700;">Informations légales</div>
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 3px; color: #bfdbfe;"><strong style="color: #ffffff;">NIF:</strong> {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 3px; color: #bfdbfe;"><strong style="color: #ffffff;">RCCM:</strong> {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="margin-bottom: 8px; color: #bfdbfe;"><strong style="color: #ffffff;">Centre:</strong> {{ $entreprise->centre_rattachement }}</div>
                    @endif
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #3b82f6; font-size: 7px; color: #93c5fd;">
                        © {{ date('Y') }} <strong style="color: #ffffff;">ExcelTax Safe X-I</strong> · <a href="https://bizgroupsarl.com" style="color: #93c5fd; text-decoration: none;">bizgroupsarl.com</a>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

