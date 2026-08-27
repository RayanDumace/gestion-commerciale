{{-- Footer Corporate OHADA - Style professionnel avec toutes les infos --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="background: #1e293b; color: white; margin-top: 30px; padding: 18px 15px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 8px;">
        <tr>
            <td style="width: 40%; vertical-align: top; padding-right: 20px;">
                <div style="font-weight: 700; margin-bottom: 8px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: white;">
                    {{ $entreprise->nom ?? 'ENTREPRISE' }}
                </div>
                <div style="color: white; line-height: 1.6; font-size: 8px;">
                    @if($entreprise && $entreprise->adresse)
                        <div style="margin-bottom: 3px; color: white;">{{ $entreprise->adresse }}</div>
                    @endif
                    @if($entreprise && $entreprise->tel_1)
                        <div style="margin-bottom: 3px; color: white;">Tél: {{ $entreprise->tel_1 }}</div>
                    @endif
                    @if($entreprise && $entreprise->email)
                        <div style="color: white;">Email: {{ $entreprise->email }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 35%; vertical-align: top; padding: 0 15px; border-left: 1px solid rgba(255,255,255,0.2); border-right: 1px solid rgba(255,255,255,0.2);">
                <div style="font-weight: 700; margin-bottom: 8px; font-size: 9px; text-transform: uppercase; color: white;">Informations légales OHADA</div>
                <div style="color: white; line-height: 1.6; font-size: 8px;">
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 3px; color: white;"><strong style="color: white;">NIF:</strong> {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 3px; color: white;"><strong style="color: white;">RCCM:</strong> {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div style="color: white;"><strong style="color: white;">Centre:</strong> {{ $entreprise->centre_rattachement }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 25%; vertical-align: top; padding-left: 20px; text-align: right;">
                <div style="color: white; line-height: 1.6; font-size: 7px;">
                    <div style="margin-bottom: 5px; color: white;">© {{ date('Y') }} <strong style="color: white;">ExcelTax Safe X-I</strong></div>
                    <div style="margin-bottom: 3px; color: white;">Développé par</div>
                    <div style="margin-bottom: 5px;"><a href="https://bizgroupsarl.com" style="color: #cbd5e1; text-decoration: none;">bizgroupsarl.com</a></div>
                    <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.2); color: white;">
                        Support: <a href="mailto:direction@bizgroupsarl.com" style="color: #cbd5e1; text-decoration: none;">direction@bizgroupsarl.com</a>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

