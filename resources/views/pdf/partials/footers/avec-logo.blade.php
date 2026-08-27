{{-- Footer avec logo - Style avec logo de l'entreprise --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="border-top: 2px solid #e5e7eb; margin-top: 30px; padding: 15px 10px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 20%; vertical-align: middle;">
                @if(file_exists(public_path('images/logo/logo-entreprise.jpg')))
                    <img src="{{ public_path('images/logo/logo-entreprise.jpg') }}" alt="Logo" style="max-height: 40px; max-width: 100px; display: block;">
                @elseif(file_exists(public_path('images/logo/logo-entreprise.png')))
                    <img src="{{ public_path('images/logo/logo-entreprise.png') }}" alt="Logo" style="max-height: 40px; max-width: 100px; display: block;">
                @elseif(file_exists(public_path('storage/logo/logo_entreprise.png')))
                    <img src="{{ public_path('storage/logo/logo_entreprise.png') }}" alt="Logo" style="max-height: 40px; max-width: 100px; display: block;">
                @elseif(file_exists(public_path('images/logo/logo.png')))
                    <img src="{{ public_path('images/logo/logo.png') }}" alt="Logo" style="max-height: 40px; max-width: 100px; display: block;">
                @endif
            </td>
            <td style="width: 60%; text-align: center; vertical-align: middle;">
                <div style="font-family: DejaVu Sans, sans-serif; font-size: 7px; color: #94a3b8;">
                    © {{ date('Y') }} <strong style="color: #64748b;">ExcelTax Safe X-I</strong>
                </div>
                <div style="font-family: DejaVu Sans, sans-serif; font-size: 7px; color: #94a3b8; margin-top: 3px;">
                    Développé par <a href="https://bizgroupsarl.com" style="color: #64748b; text-decoration: none;">bizgroupsarl.com</a>
                </div>
            </td>
            <td style="width: 20%; text-align: right; vertical-align: middle; font-size: 7px; color: #94a3b8;">
                <div>Support</div>
                <div><a href="mailto:direction@bizgroupsarl.com" style="color: #64748b; text-decoration: none;">direction@bizgroupsarl.com</a></div>
            </td>
        </tr>
    </table>
</div>

