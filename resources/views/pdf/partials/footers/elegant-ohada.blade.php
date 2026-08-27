{{-- Footer élégant OHADA - Informations complètes et design soigné --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="background: #f1f5f9; border-top: 3px solid #1e3a8a; margin-top: 30px; padding: 20px 15px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 8px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 20px;">
                <div style="font-weight: 700; color: #1e3a8a; margin-bottom: 8px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;">
                    {{ $entreprise->nom ?? 'ENTREPRISE' }}
                </div>
                <div style="color: #475569; line-height: 1.6;">
                    @if($entreprise && $entreprise->adresse)
                        <div style="margin-bottom: 4px;">{{ $entreprise->adresse }}</div>
                    @endif
                    @if($entreprise && $entreprise->tel_1)
                        <div style="margin-bottom: 4px;">Tél: {{ $entreprise->tel_1 }}@if($entreprise->tel_2) / {{ $entreprise->tel_2 }}@endif</div>
                    @endif
                    @if($entreprise && $entreprise->email)
                        <div style="margin-bottom: 4px;">Email: {{ $entreprise->email }}</div>
                    @endif
                    @if($entreprise && $entreprise->site_web)
                        <div>Site: {{ $entreprise->site_web }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; text-align: right; padding-left: 20px; border-left: 2px solid #cbd5e1;">
                <div style="color: #64748b; line-height: 1.6;">
                    <div style="margin-bottom: 5px; color: #1e3a8a; font-weight: 700;">Informations légales</div>
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 3px;"><strong>NIF:</strong> {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 3px;"><strong>RCCM:</strong> {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="margin-bottom: 8px;"><strong>Centre:</strong> {{ $entreprise->centre_rattachement }}</div>
                    @endif
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #cbd5e1; font-size: 7px;">
                        © {{ date('Y') }} <strong>ExcelTax Safe X-I</strong> · Développé par <a href="https://bizgroupsarl.com" style="color: #1e3a8a; text-decoration: none;">bizgroupsarl.com</a>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

