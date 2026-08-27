{{-- Footer complet - Informations détaillées --}}

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
@endphp

<div style="background: #f8fafc; border-top: 2px solid #e5e7eb; margin-top: 30px; padding: 15px 10px;">
    <table cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; font-size: 8px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 15px;">
                <div style="font-weight: 700; color: #1e293b; margin-bottom: 5px; font-size: 9px;">{{ $entreprise->nom ?? 'ENTREPRISE' }}</div>
                <div style="color: #64748b; line-height: 1.4;">
                    @if($entreprise && $entreprise->adresse){{ $entreprise->adresse }}<br>@endif
                    @if($entreprise && $entreprise->tel_1)Tél: {{ $entreprise->tel_1 }}@endif
                    @if($entreprise && $entreprise->email) | Email: {{ $entreprise->email }}@endif
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; text-align: right; padding-left: 15px;">
                <div style="color: #64748b; line-height: 1.4;">
                    <div style="margin-bottom: 3px;">© {{ date('Y') }} <strong>ExcelTax Safe X-I</strong></div>
                    <div>Développé par <a href="https://bizgroupsarl.com" style="color: #3b82f6; text-decoration: none;">bizgroupsarl.com</a></div>
                    <div>Support: <a href="mailto:direction@bizgroupsarl.com" style="color: #3b82f6; text-decoration: none;">direction@bizgroupsarl.com</a></div>
                </div>
            </td>
        </tr>
    </table>
</div>

