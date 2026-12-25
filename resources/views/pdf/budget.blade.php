<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 20px; }
        .header { width:100%; margin-bottom: 18px; border-bottom: 2px solid #0f766e; padding-bottom: 10px; }
        .title { font-size: 20px; font-weight: bold; color: #0f766e; margin: 0; }
        .muted { color: #6b7280; font-size: 10px; }
        .grid { width:100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid td { vertical-align: top; padding: 4px 6px; }
        .box { border:1px solid #e5e7eb; border-radius: 6px; padding: 8px; background:#f9fafb; }
        .kpi { width:100%; border-collapse: separate; border-spacing: 8px 0; margin: 10px 0 16px 0; }
        .kpi td { border:1px solid #e5e7eb; background:#f8fafc; padding:10px; border-radius:6px; width:25%; }
        .kpi .label { font-size:9px; color:#6b7280; text-transform:uppercase; }
        .kpi .value { font-size:14px; font-weight:bold; margin-top:4px; color:#111827; }
        table.data { width:100%; border-collapse: collapse; }
        table.data th { background:#ecfdf5; color:#065f46; border:1px solid #d1d5db; padding:7px 6px; font-size:10px; text-align:left; }
        table.data td { border:1px solid #e5e7eb; padding:6px; font-size:10px; }
        table.data td.num { text-align:right; white-space:nowrap; }
        .footer { margin-top: 18px; font-size: 9px; color:#6b7280; border-top:1px solid #e5e7eb; padding-top:8px; }
        .right { text-align:right; }
    </style>
</head>
<body>
    @php
        $nomEntreprise = $entreprise->nom ?? $entreprise->nom_societe ?? $entreprise->raison_sociale ?? config('app.name');
        $telEntreprise = $entreprise->tel_1 ?? $entreprise->telephone ?? $entreprise->tel ?? '';
        $emailEntreprise = $entreprise->email ?? '';
        $adresseEntreprise = $entreprise->adresse ?? '';
        $villeEntreprise = trim(($entreprise->ville ?? '') . ' ' . ($entreprise->pays ?? ''));
        $identifiantEntreprise = $entreprise->num_contribuable ?? $entreprise->nui ?? $entreprise->rcc ?? $entreprise->siret ?? '';
        $exerciceLib = '—';
        if ($exercice) {
            $debut = !empty($exercice->date_debut) ? \Illuminate\Support\Carbon::parse($exercice->date_debut)->format('d/m/Y') : null;
            $fin = !empty($exercice->date_fin) ? \Illuminate\Support\Carbon::parse($exercice->date_fin)->format('d/m/Y') : null;
            $codeEx = $exercice->code ?? $exercice->intitule ?? $exercice->libelle ?? '';
            $periode = ($debut && $fin) ? ($debut . ' - ' . $fin) : ($debut ?: ($fin ?: ''));
            $exerciceLib = trim($codeEx . ($periode ? ' (' . $periode . ')' : ''));
            if ($exerciceLib === '') $exerciceLib = '—';
        }
    @endphp
    <table class="header">
        <tr>
            <td style="width:58%;">
                <table style="border-collapse:collapse;">
                    <tr>
                        @if(!empty($logoData))
                            <td style="vertical-align:top; padding-right:12px;">
                                <img src="{{ $logoData }}" alt="Logo" style="height:58px; max-width:110px; object-fit:contain;">
                            </td>
                        @endif
                        <td style="vertical-align:top;">
                            <div class="title">BUDGET PRÉVISIONNEL</div>
                            <div style="margin-top:6px; font-size:13px; font-weight:bold;">{{ $budget->code }} — {{ $budget->libelle }}</div>
                            <div class="muted" style="margin-top:4px;">Exercice en cours : {{ $exerciceLib }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width:42%;" class="right">
                <div style="font-weight:bold; font-size:12px; color:#111827;">{{ $nomEntreprise }}</div>
                @if($adresseEntreprise)<div class="muted">{{ $adresseEntreprise }}</div>@endif
                <div class="muted">{{ trim($villeEntreprise) }}</div>
                <div class="muted">{{ $telEntreprise }}{{ ($telEntreprise && $emailEntreprise) ? ' | ' : '' }}{{ $emailEntreprise }}</div>
                @if($identifiantEntreprise)<div class="muted">N° contribuable/ID : {{ $identifiantEntreprise }}</div>@endif
                <div class="muted" style="margin-top:6px;">Date d'export : {{ $dateExport->format('d/m/Y H:i:s') }}</div>
                <div class="muted">Logiciel : {{ $logicielNom }} v{{ $logicielVersion }}</div>
            </td>
        </tr>
    </table>

    <table class="kpi">
        <tr>
            <td><div class="label">Total prévu</div><div class="value">{{ number_format($totalPrevu, 0, ',', ' ') }}</div></td>
            <td><div class="label">Total réalisé</div><div class="value">{{ number_format($totalRealise, 0, ',', ' ') }}</div></td>
            <td><div class="label">Écart (Réalisé - Prévu)</div><div class="value" style="color:{{ $ecart >= 0 ? '#047857' : '#b91c1c' }};">{{ number_format($ecart, 0, ',', ' ') }}</div></td>
            <td><div class="label">Taux de réalisation</div><div class="value">{{ $taux !== null ? number_format($taux, 1, ',', ' ') . ' %' : '—' }}</div></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Compte</th>
                <th>Cpte général</th>
                <th>Intitulé</th>
                <th>Nature</th>
                <th>Mode</th>
                <th class="right">Prévu</th>
                <th class="right">Réalisé</th>
                <th class="right">Écart</th>
                <th class="right">Taux réal.</th>
            </tr>
        </thead>
        <tbody>
            @forelse($lignes as $l)
                @php
                    $prevu = (float) ($l->montant_prevu ?? 0);
                    $realise = (float) ($l->montant_realise ?? 0);
                    $e = $realise - $prevu;
                    $t = $prevu != 0 ? ($realise / $prevu) * 100 : null;
                @endphp
                <tr>
                    <td>{{ $l->compte }}</td>
                    <td>{{ $l->compte_general ?? '-' }}</td>
                    <td>{{ $l->intitule ?? '-' }}</td>
                    <td>{{ $l->nature ?? '-' }}</td>
                    <td>{{ $l->mode_prevision ?? '-' }}</td>
                    <td class="num">{{ number_format($prevu, 0, ',', ' ') }}</td>
                    <td class="num">{{ number_format($realise, 0, ',', ' ') }}</td>
                    <td class="num" style="color:{{ $e >= 0 ? '#047857' : '#b91c1c' }};">{{ number_format($e, 0, ',', ' ') }}</td>
                    <td class="num">{{ $t !== null ? number_format($t, 1, ',', ' ') . ' %' : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center; color:#6b7280; padding:14px;">Aucune ligne budgétaire.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <table style="width:100%;">
            <tr>
                <td>
                    {{ $nomEntreprise }}@if($identifiantEntreprise) — {{ $identifiantEntreprise }}@endif
                </td>
                <td class="right">
                    Exporté par {{ $logicielNom }} v{{ $logicielVersion }} le {{ $dateExport->format('d/m/Y à H:i:s') }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
