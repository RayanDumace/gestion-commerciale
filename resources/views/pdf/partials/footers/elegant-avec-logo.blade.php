{{-- Footer élégant avec logo - Design soigné avec logo de l'entreprise --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="background: #f8fafc; border-top: 3px solid #6366f1; margin-top: 30px; padding: 18px 15px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 20%; vertical-align: middle;">
                @php
                    $logoPath = null;
                    if(file_exists(public_path('images/logo/logo-entreprise.jpg'))) {
                        $logoPath = public_path('images/logo/logo-entreprise.jpg');
                    } elseif(file_exists(public_path('images/logo/logo-entreprise.png'))) {
                        $logoPath = public_path('images/logo/logo-entreprise.png');
                    } elseif(file_exists(public_path('storage/logo/logo_entreprise.png'))) {
                        $logoPath = public_path('storage/logo/logo_entreprise.png');
                    } elseif(file_exists(public_path('images/logo/logo.png'))) {
                        $logoPath = public_path('images/logo/logo.png');
                    }
                @endphp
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
                    <div style="margin-bottom: 3px;">© {{ date('Y') }} <strong style="color: #1e293b;">ExcelTax Safe X-I</strong></div>
                    <div>Développé par <a href="https://bizgroupsarl.com" style="color: #6366f1; text-decoration: none;">bizgroupsarl.com</a></div>
                    <div style="margin-top: 5px;">Support: <a href="mailto:direction@bizgroupsarl.com" style="color: #6366f1; text-decoration: none;">direction@bizgroupsarl.com</a></div>
                </div>
            </td>
        </tr>
    </table>
</div>

