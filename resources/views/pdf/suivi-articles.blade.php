<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Suivi des articles - {{ $article->code ?? 'Article' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; line-height: 1.3; padding: 12px; }
        h1 { font-size: 14px; margin-bottom: 8px; color: #166534; }
        h2 { font-size: 10px; margin: 12px 0 6px; color: #374151; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { padding: 5px 6px; border: 1px solid #000; }
        th { background-color: #166534; color: white; font-weight: bold; text-align: left; }
        .text-right { text-align: right; }
        .summary-table td { font-weight: bold; }
        .period { font-size: 8px; color: #6b7280; margin-bottom: 8px; }
    </style>
</head>
<body>
    <h1>Suivi des articles – {{ $article->nom ?? $article->code ?? 'Article' }}</h1>
    <p class="period">
        Période : {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') : 'Début' }}
        → {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d/m/Y') : 'Fin' }}
    </p>

    <h2>Résumé</h2>
    <table class="summary-table">
        <tr>
            <td style="width: 25%;">Stock initial (période)</td>
            <td class="text-right" style="width: 25%;">{{ \App\Support\NumberDisplay::format($summary['stock_initial'], 3, ',', ' ') }}</td>
            <td style="width: 25%;">Total sorties</td>
            <td class="text-right" style="width: 25%;">{{ \App\Support\NumberDisplay::format($summary['total_out'], 3, ',', ' ') }}</td>
        </tr>
        <tr>
            <td>Total entrées</td>
            <td class="text-right">{{ \App\Support\NumberDisplay::format($summary['total_in'], 3, ',', ' ') }}</td>
            <td>Stock final (période)</td>
            <td class="text-right">{{ \App\Support\NumberDisplay::format($summary['stock_final'], 3, ',', ' ') }}</td>
        </tr>
    </table>

    @if(count($chartEvolution) > 0)
    <h2>Évolution du stock (solde par date)</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th class="text-right">Solde</th>
            </tr>
        </thead>
        <tbody>
            @foreach($chartEvolution as $row)
            <tr>
                <td>{{ $row['date'] }}</td>
                <td class="text-right">{{ \App\Support\NumberDisplay::format($row['balance'], 3, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(count($chartEntriesVsExits) > 0)
    <h2>Entrées vs sorties par date</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th class="text-right">Entrées</th>
                <th class="text-right">Sorties</th>
            </tr>
        </thead>
        <tbody>
            @foreach($chartEntriesVsExits as $row)
            <tr>
                <td>{{ $row['date'] }}</td>
                <td class="text-right">{{ \App\Support\NumberDisplay::format($row['entrees'], 3, ',', ' ') }}</td>
                <td class="text-right">{{ \App\Support\NumberDisplay::format($row['sorties'], 3, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <h2>Mouvements détaillés (arborescence)</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Agence</th>
                <th>Type</th>
                <th>Provenance</th>
                <th>Destination</th>
                <th class="text-right">Quantité</th>
                <th>Référence</th>
                <th>Utilisateur</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements_tree ?? [] as $m)
            <tr>
                <td style="padding-left: {{ 8 + ($m['depth'] ?? 0) * 12 }}px;">{{ $m['date'] }}</td>
                <td>{{ $m['agence'] }}</td>
                <td>{{ $m['type'] }}</td>
                <td>{{ $m['provenance'] }}</td>
                <td>{{ $m['destination'] }}</td>
                <td class="text-right">{{ \App\Support\NumberDisplay::format($m['quantite'], 3, ',', ' ') }}</td>
                <td>{{ $m['reference'] }}</td>
                <td>{{ $m['utilisateur'] }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 16px;">Aucun mouvement sur la période.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
