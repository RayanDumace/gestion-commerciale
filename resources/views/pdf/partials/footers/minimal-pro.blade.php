{{-- Footer Minimal Professionnel - Style épuré et élégant --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="border-top: 2px solid #0f172a; margin-top: 30px; padding: 15px 10px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 7px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div style="color: #64748b; line-height: 1.5;">
                    @if($entreprise && $entreprise->num_contribuable)
                        <span style="margin-right: 15px;"><strong style="color: #0f172a;">NIF:</strong> {{ $entreprise->num_contribuable }}</span>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <span style="margin-right: 15px;"><strong style="color: #0f172a;">RCCM:</strong> {{ $entreprise->siret }}</span>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <span><strong style="color: #0f172a;">Centre:</strong> {{ $entreprise->centre_rattachement }}</span>
                    @endif
                </div>
            </td>
            <td style="width: 40%; vertical-align: top; text-align: right;">
                <div style="color: #94a3b8; font-size: 6px;">
                    © {{ date('Y') }} <strong style="color: #64748b;">ExcelTax Safe X-I</strong> · <a href="https://bizgroupsarl.com" style="color: #0f172a; text-decoration: none;">bizgroupsarl.com</a>
                </div>
            </td>
        </tr>
    </table>
</div>

