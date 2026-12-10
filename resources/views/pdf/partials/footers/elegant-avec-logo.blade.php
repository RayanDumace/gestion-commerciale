{{-- Footer élégant avec logo - Design soigné avec logo de l'entreprise --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $logoPath = $entreprise && method_exists($entreprise, 'resolveLogoFilePath')
        ? $entreprise->resolveLogoFilePath()
        : null;
@endphp

<div style="background: #f8fafc; border-top: 3px solid #6366f1; margin-top: 30px; padding: 18px 15px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 20%; vertical-align: middle;">
                @if($logoPath)
                    <img src="{{ $logoPath }}" alt="Logo" style="max-height: 50px; max-width: 120px; display: block;">
                @endif
            </td>
            <td style="width: 50%; vertical-align: middle; padding: 0 15px;">
                <div style="font-size: 8px; color: #475569; line-height: 1.5;">
                    @if($entreprise && $entreprise->num_contribuable)
                        <div style="margin-bottom: 3px;"><strong style="color: #6366f1;">NIF:</strong> {{ $entreprise->num_contribuable }}</div>
                    @endif
                    @if($entreprise && $entreprise->siret)
                        <div style="margin-bottom: 3px;"><strong style="color: #6366f1;">RCCM:</strong> {{ $entreprise->siret }}</div>
                    @endif
                    @if($entreprise && $entreprise->centre_rattachement)
                        <div><strong style="color: #6366f1;">Centre:</strong> {{ $entreprise->centre_rattachement }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 30%; vertical-align: middle; text-align: right; font-size: 7px; color: #64748b;">
                <div style="line-height: 1.5;">
                    <div style="margin-bottom: 3px;">© {{ date('Y') }} <strong style="color: #1e293b;">Exceltax&nbsp; X-I</strong><br>Support : direction@bizgroupsarl.com</div>


                </div>
            </td>
        </tr>
    </table>
</div>

