{{-- Footer avec logo - Style avec logo de l'entreprise --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $logoPath = $entreprise && method_exists($entreprise, 'resolveLogoFilePath')
        ? $entreprise->resolveLogoFilePath()
        : null;
@endphp

<div style="border-top: 2px solid #e5e7eb; margin-top: 30px; padding: 15px 10px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 20%; vertical-align: middle;">
                @if($logoPath)
                    <img src="{{ $logoPath }}" alt="Logo" style="max-height: 40px; max-width: 100px; display: block;">
                @endif
            </td>
            <td style="width: 60%; text-align: center; vertical-align: middle;">
                <div style="font-family: DejaVu Sans, sans-serif; font-size: 7px; color: #94a3b8;">
                    © {{ date('Y') }} <strong style="color: #64748b;">Exceltax&nbsp; X-I</strong><br>Support : direction@bizgroupsarl.com
                </div>

            </td>
            <td style="width: 20%; text-align: right; vertical-align: middle; font-size: 7px; color: #94a3b8;">


            </td>
        </tr>
    </table>
</div>

