<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $data['titre'] }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.25; }
        .header { text-align: center; margin: 8px 0 10px; padding-bottom: 6px; border-bottom: 2px solid #4f46e5; }
        .header h1 { font-size: 16px; color: #4338ca; margin-bottom: 2px; letter-spacing: 0.4px; }
        .header .subtitle { font-size: 8px; color: #6b7280; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .meta td { vertical-align: top; padding: 3px 5px; }
        .meta .box { border: 1px solid #e5e7eb; background: #f9fafb; border-radius: 4px; }
        .meta .label { font-size: 6.5px; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; font-weight: bold; }
        .meta .value { font-size: 8.5px; color: #111827; font-weight: bold; }
        .filtres { margin-bottom: 8px; padding: 5px 7px; border: 1px dashed #c7d2fe; background: #eef2ff; border-radius: 4px; font-size: 7px; color: #4338ca; }
        table.liste { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.liste thead { background: #4f46e5; color: #ffffff; }
        table.liste thead th { padding: 4px 3px; text-align: left; font-size: 6.5px; text-transform: uppercase; letter-spacing: 0.3px; }
        table.liste tbody td { padding: 3px; border-bottom: 1px solid #e5e7eb; font-size: 7px; vertical-align: top; }
        table.liste tbody tr:nth-child(even) { background: #f8fafc; }
        table.liste tfoot td { padding: 4px 3px; font-size: 7.5px; font-weight: bold; background: #eef2ff; border-top: 1px solid #4f46e5; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .muted { color: #6b7280; }
        .small { font-size: 6.5px; }
        .group { margin-bottom: 10px; page-break-inside: avoid; }
        .group-title { width: 100%; border-collapse: collapse; margin-bottom: 2px; }
        .group-title td { padding: 4px 6px; background: #e0e7ff; border-left: 3px solid #4f46e5; font-size: 8px; font-weight: bold; color: #312e81; }
        .group-title .count { font-weight: normal; font-size: 7px; color: #4338ca; }
        .badge { display: inline-block; padding: 1px 4px; border-radius: 6px; font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .badge-actif { background: #d1fae5; color: #065f46; }
        .badge-inactif { background: #e5e7eb; color: #374151; }
        .badge-autre { background: #fef3c7; color: #92400e; }
        .totaux { margin-top: 10px; border: 1px solid #4f46e5; background: #eef2ff; border-radius: 5px; padding: 7px 9px; page-break-inside: avoid; }
        .totaux h3 { font-size: 8.5px; color: #312e81; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
        .totaux table { width: 100%; border-collapse: collapse; }
        .totaux td { padding: 2px 3px; font-size: 7.5px; }
        .totaux .libelle { color: #4338ca; font-weight: bold; }
        .totaux .montant { text-align: right; font-weight: bold; color: #111827; }
        .totaux .final td { border-top: 1px solid #4f46e5; padding-top: 4px; font-size: 8.5px; }
        @page { margin: 10mm 8mm 12mm 8mm; }
    </style>
</head>
<body>
@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleHeader = $entreprise->modele_header ?? 'classique';
    $modeleFooter = $entreprise->modele_footer ?? 'simple';
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (!in_array($modeleHeader, $headersDisponibles)) {
        $modeleHeader = 'classique';
    }
    if (!in_array($modeleFooter, $footersDisponibles)) {
        $modeleFooter = 'simple';
    }
    $estClient = $data['type'] === 'clients';
    $modeLabel = $data['mode'] === 'auxiliaire' ? 'État auxiliaire comptable' : 'Liste des tiers';
    $devise = 'FCFA';
@endphp

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => strtoupper($data['titre']), 'document_code' => null])

    <div class="header">
        <h1>{{ strtoupper($data['titre']) }}</h1>
        <div class="subtitle">Classe 4 — {{ $estClient ? 'Clients et comptes rattachés (41)' : 'Fournisseurs et comptes rattachés (40)' }}</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 30%;">
                <div class="box" style="padding: 5px 7px;">
                    <div class="label">Type d'état</div>
                    <div class="value">{{ $modeLabel }}</div>
                </div>
            </td>
            <td style="width: 20%;">
                <div class="box" style="padding: 5px 7px;">
                    <div class="label">Nombre de tiers</div>
                    <div class="value">{{ $data['total'] }}</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="box" style="padding: 5px 7px;">
                    <div class="label">Comptes collectifs</div>
                    <div class="value">{{ count($data['groupes']) }}</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="box" style="padding: 5px 7px;">
                    <div class="label">Généré le</div>
                    <div class="value">{{ $date_generation->format('d/m/Y à H:i') }}</div>
                </div>
            </td>
        </tr>
    </table>

    @if(count($data['filtres']))
        <div class="filtres">
            <strong>Filtres appliqués :</strong> {{ implode(' · ', $data['filtres']) }}
        </div>
    @endif

    @if($data['total'] === 0)
        <table class="liste">
            <tbody>
                <tr>
                    <td class="text-center muted" style="padding: 24px;">
                        Aucun tiers ne correspond aux filtres appliqués.
                    </td>
                </tr>
            </tbody>
        </table>
    @elseif($data['mode'] === 'auxiliaire')
        @foreach($data['groupes'] as $groupe)
            <div class="group">
                <table class="group-title">
                    <tr>
                        <td>
                            Compte {{ $groupe['compte_collectif'] }} — {{ $groupe['compte_collectif_libelle'] }}
                            <span class="count">({{ $groupe['nombre'] }} tiers)</span>
                        </td>
                    </tr>
                </table>

                <table class="liste">
                    <thead>
                        <tr>
                            <th style="width: 3%;">#</th>
                            <th style="width: 10%;">Code tiers</th>
                            <th style="width: 22%;">Tiers</th>
                            <th style="width: 13%;">NUI / RCCM</th>
                            <th style="width: 16%;">Contact</th>
                            <th style="width: 12%;">Conditions</th>
                            <th style="width: 7%;" class="text-right">Débit</th>
                            <th style="width: 7%;" class="text-right">Crédit</th>
                            <th style="width: 10%;" class="text-right">Solde</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groupe['tiers'] as $index => $tier)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="mono">
                                    {{ $tier['code'] ?: '—' }}
                                    @if($tier['code_secondaire'] && $tier['code_secondaire'] !== $tier['code'])
                                        <div class="small muted">{{ $tier['code_secondaire'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $tier['nom'] ?: '—' }}</strong>
                                    @if($tier['ville'])
                                        <div class="small muted">{{ $tier['ville'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $tier['nui'] ?: '—' }}
                                    @if($tier['rcc'])
                                        <div class="small muted">{{ $tier['rcc'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $tier['telephone'] ?: '—' }}
                                    @if($tier['email'])
                                        <div class="small muted">{{ $tier['email'] }}</div>
                                    @endif
                                </td>
                                <td>{{ $tier['conditions_paiement'] ?: '—' }}</td>
                                <td class="text-right">{{ number_format($tier['debit'], 0, ',', ' ') }}</td>
                                <td class="text-right">{{ number_format($tier['credit'], 0, ',', ' ') }}</td>
                                <td class="text-right"><strong>{{ number_format($tier['solde'], 0, ',', ' ') }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6">Sous-total {{ $groupe['compte_collectif'] }}</td>
                            <td class="text-right">{{ number_format($groupe['debit'], 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($groupe['credit'], 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($groupe['solde'], 0, ',', ' ') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endforeach
    @else
        <table class="liste">
            <thead>
                <tr>
                    <th style="width: 3%;">#</th>
                    <th style="width: 10%;">Code</th>
                    <th style="width: 21%;">Tiers</th>
                    <th style="width: 10%;">Compte</th>
                    <th style="width: 12%;">NUI / RCCM</th>
                    <th style="width: 15%;">Contact</th>
                    <th style="width: 10%;">Ville</th>
                    <th style="width: 10%;">Conditions</th>
                    <th style="width: 6%;">Statut</th>
                    @if($data['avec_soldes'])
                        <th style="width: 9%;" class="text-right">Solde</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($data['tiers'] as $index => $tier)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="mono">{{ $tier['code'] ?: '—' }}</td>
                        <td>
                            <strong>{{ $tier['nom'] ?: '—' }}</strong>
                            @if($tier['raison_sociale'] && $tier['raison_sociale'] !== $tier['nom'])
                                <div class="small muted">{{ $tier['raison_sociale'] }}</div>
                            @endif
                        </td>
                        <td class="mono">{{ $tier['compte_collectif'] }}</td>
                        <td>
                            {{ $tier['nui'] ?: '—' }}
                            @if($tier['rcc'])
                                <div class="small muted">{{ $tier['rcc'] }}</div>
                            @endif
                        </td>
                        <td>
                            {{ $tier['telephone'] ?: '—' }}
                            @if($tier['email'])
                                <div class="small muted">{{ $tier['email'] }}</div>
                            @endif
                        </td>
                        <td>{{ $tier['ville'] ?: '—' }}</td>
                        <td>{{ $tier['conditions_paiement'] ?: '—' }}</td>
                        <td>
                            <span class="badge {{ $tier['statut'] === 'actif' ? 'badge-actif' : 'badge-inactif' }}">
                                {{ $tier['statut'] ?: '—' }}
                            </span>
                        </td>
                        @if($data['avec_soldes'])
                            <td class="text-right"><strong>{{ number_format($tier['solde'], 0, ',', ' ') }}</strong></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($data['avec_soldes'] && $data['total'] > 0)
        <div class="totaux">
            <h3>Récapitulatif et contrôle du plan tiers</h3>
            <table>
                <tr>
                    <td class="libelle">Nombre total de tiers</td>
                    <td class="montant">{{ $data['total'] }}</td>
                </tr>
                <tr>
                    <td class="libelle">Total débit</td>
                    <td class="montant">{{ number_format($data['total_debit'], 0, ',', ' ') }} {{ $devise }}</td>
                </tr>
                <tr>
                    <td class="libelle">Total crédit</td>
                    <td class="montant">{{ number_format($data['total_credit'], 0, ',', ' ') }} {{ $devise }}</td>
                </tr>
                <tr class="final">
                    <td class="libelle">Solde net du plan tiers</td>
                    <td class="montant">{{ number_format($data['total_solde'], 0, ',', ' ') }} {{ $devise }}</td>
                </tr>
            </table>

            @if($data['ventilation'])
                <h3 style="margin-top: 8px;">Ventilation par compte collectif</h3>
                <table>
                    <thead>
                        <tr>
                            <th style="text-align: left;">Compte collectif</th>
                            <th style="text-align: left;">Libellé</th>
                            <th class="text-right">Tiers</th>
                            <th class="text-right">Débit</th>
                            <th class="text-right">Crédit</th>
                            <th class="text-right">Solde</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['groupes'] as $groupe)
                            <tr>
                                <td class="mono">{{ $groupe['compte_collectif'] }}</td>
                                <td>{{ $groupe['compte_collectif_libelle'] }}</td>
                                <td class="text-right">{{ $groupe['nombre'] }}</td>
                                <td class="text-right">{{ number_format($groupe['debit'], 0, ',', ' ') }}</td>
                                <td class="text-right">{{ number_format($groupe['credit'], 0, ',', ' ') }}</td>
                                <td class="text-right">{{ number_format($groupe['solde'], 0, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
