<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport chiffre d'affaires</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #1d4ed8; }
        h2 { font-size: 12px; margin: 18px 0 6px; color: #1e40af; border-bottom: 1px solid #dbeafe; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #e5e7eb; padding: 4px 6px; text-align: left; }
        th { background: #eff6ff; font-weight: bold; }
        .right { text-align: right; }
        .muted { color: #6b7280; }
        ul { margin: 4px 0 8px 16px; padding: 0; }
        li { margin-bottom: 3px; }
        .header { display: flex; justify-content: space-between; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Chiffre d'affaires — Analyse financière</h1>
            <div class="muted">{{ $entreprise->nom ?? 'Rapport commercial' }}</div>
        </div>
        <div class="muted" style="text-align: right;">
            {{ $code_document }}<br>
            Période : {{ $rapport['periode']['libelle'] }}
        </div>
    </div>

    <h2>Indicateurs clés</h2>
    <table>
        <tr>
            <th>CA HT</th><th>TVA</th><th>Précompte</th><th>CA TTC</th><th>Avoirs</th><th>CA net TTC</th>
        </tr>
        <tr>
            <td class="right">{{ number_format($rapport['kpis']['ca_ht'], 0, ',', ' ') }}</td>
            <td class="right">{{ number_format($rapport['kpis']['tva'], 0, ',', ' ') }}</td>
            <td class="right">{{ number_format($rapport['kpis']['precompte'], 0, ',', ' ') }}</td>
            <td class="right">{{ number_format($rapport['kpis']['ca_ttc'], 0, ',', ' ') }}</td>
            <td class="right">{{ number_format($rapport['kpis']['avoirs'], 0, ',', ' ') }}</td>
            <td class="right">{{ number_format($rapport['kpis']['ca_net_ttc'], 0, ',', ' ') }}</td>
        </tr>
        <tr>
            <th>Encaissements</th><th>Créances</th><th>Taux recouvrement</th><th>Factures</th><th>Panier moyen</th><th>Équilibre</th>
        </tr>
        <tr>
            <td class="right">{{ number_format($rapport['kpis']['encaissements'], 0, ',', ' ') }}</td>
            <td class="right">{{ number_format($rapport['kpis']['creances'], 0, ',', ' ') }}</td>
            <td class="right">{{ number_format($rapport['kpis']['taux_recouvrement'], 1, ',', ' ') }} %</td>
            <td class="right">{{ $rapport['kpis']['nombre_factures'] }}</td>
            <td class="right">{{ number_format($rapport['kpis']['panier_moyen'], 0, ',', ' ') }}</td>
            <td class="right">{{ $rapport['kpis']['equilibre'] ? 'OK' : 'Écart' }}</td>
        </tr>
    </table>

    <h2>Synthèse</h2>
    <ul>
        @foreach ($rapport['synthese'] as $phrase)
            <li>{{ $phrase }}</li>
        @endforeach
    </ul>

    <h2>Évolution mensuelle</h2>
    <table>
        <tr><th>Mois</th><th class="right">CA HT</th><th class="right">CA TTC</th><th class="right">Encaissements</th><th class="right">Créances</th></tr>
        @foreach ($rapport['evolution'] as $point)
            <tr>
                <td>{{ $point['libelle'] }}</td>
                <td class="right">{{ number_format($point['ca_ht'], 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($point['ca_ttc'], 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($point['encaissements'], 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($point['creances'], 0, ',', ' ') }}</td>
            </tr>
        @endforeach
    </table>

    @foreach (['client' => 'Top clients', 'agence' => 'Répartition par agence', 'produit' => 'Top produits'] as $dimension => $titre)
        <h2>{{ $titre }}</h2>
        <table>
            <tr><th>Libellé</th><th class="right">Factures</th><th class="right">CA TTC</th><th class="right">Part</th></tr>
            @foreach (array_slice($rapport['classements'][$dimension], 0, 10) as $element)
                <tr>
                    <td>{{ $element['libelle'] }}</td>
                    <td class="right">{{ $element['nombre_factures'] }}</td>
                    <td class="right">{{ number_format($element['ca_ttc'], 0, ',', ' ') }}</td>
                    <td class="right">{{ number_format($element['part_du_ca'], 1, ',', ' ') }} %</td>
                </tr>
            @endforeach
        </table>
    @endforeach

    <h2>Écritures comptables</h2>
    <table>
        <tr><th>Date</th><th>N° pièce</th><th>Client</th><th class="right">TTC</th><th class="right">Avoirs</th><th class="right">Encaissé</th><th class="right">Reste</th></tr>
        @foreach (array_slice($rapport['ecritures'], 0, 40) as $ecriture)
            <tr>
                <td>{{ $ecriture['date'] }}</td>
                <td>{{ $ecriture['numero'] }}</td>
                <td>{{ $ecriture['client'] }}</td>
                <td class="right">{{ number_format($ecriture['ttc'], 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($ecriture['avoirs'], 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($ecriture['paye'], 0, ',', ' ') }}</td>
                <td class="right">{{ number_format($ecriture['reste'], 0, ',', ' ') }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
