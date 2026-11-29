<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertes de Stock - {{ $entrepot->libelle }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background-color: #dc3545;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px 8px 0 0;
        }

        .content {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 0 0 8px 8px;
        }

        .alert-section {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 5px;
        }

        .rupture {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .alerte {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }

        .stock-item {
            background-color: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 3px;
            border-left: 4px solid #007bff;
        }

        .stock-item.rupture {
            border-left-color: #dc3545;
        }

        .stock-item.alerte {
            border-left-color: #ffc107;
        }

        .footer {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #6c757d;
        }

        .stats {
            background-color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .stat-item {
            display: inline-block;
            margin-right: 20px;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>🚨 Alertes de Stock</h1>
        <p>Entrepôt: {{ $entrepot->libelle }}</p>
        <p>Date: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <div class="content">
        <div class="stats">
            <div class="stat-item">
                <span style="color: #dc3545;">❌ Ruptures: {{ $ruptures->count() }}</span>
            </div>
            <div class="stat-item">
                <span style="color: #ffc107;">⚠️ Alertes: {{ $alertes->count() }}</span>
            </div>
            <div class="stat-item">
                <span style="color: #007bff;">📦 Total: {{ $totalAlertes }}</span>
            </div>
        </div>

        @if($ruptures->count() > 0)
            <div class="alert-section rupture">
                <h3>❌ Articles en Rupture ({{ $ruptures->count() }})</h3>
                <p>Ces articles ont un stock nul ou négatif et nécessitent une réapprovisionnement urgent.</p>

                @foreach($ruptures as $stock)
                    <div class="stock-item rupture">
                        <strong>{{ $stock->article->nom }}</strong> ({{ $stock->article->code }})<br>
                        <small>
                            Catégorie: {{ $stock->article->categorie->libelle ?? 'Non définie' }}<br>
                            Stock actuel: <strong>{{ \App\Support\NumberDisplay::format($stock->stock_actuel, 4, ',', ' ') }} {{ $stock->article->unite }}</strong><br>
                            Seuil d'alerte: {{ $stock->seuil_alerte ?? 'Non défini' }} {{ $stock->article->unite }}
                        </small>
                    </div>
                @endforeach
            </div>
        @endif

        @if($alertes->count() > 0)
            <div class="alert-section alerte">
                <h3>⚠️ Articles en Alerte ({{ $alertes->count() }})</h3>
                <p>Ces articles ont un stock inférieur ou égal au seuil d'alerte défini.</p>

                @foreach($alertes as $stock)
                    <div class="stock-item alerte">
                        <strong>{{ $stock->article->nom }}</strong> ({{ $stock->article->code }})<br>
                        <small>
                            Catégorie: {{ $stock->article->categorie->libelle ?? 'Non définie' }}<br>
                            Stock actuel: <strong>{{ \App\Support\NumberDisplay::format($stock->stock_actuel, 4, ',', ' ') }} {{ $stock->article->unite }}</strong><br>
                            Seuil d'alerte: {{ $stock->seuil_alerte }} {{ $stock->article->unite }}
                        </small>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="footer">
            <p><strong>Actions recommandées:</strong></p>
            <ul>
                <li>Vérifier les commandes en cours pour ces articles</li>
                <li>Contacter les fournisseurs pour les articles en rupture</li>
                <li>Planifier les réapprovisionnements</li>
                <li>Réviser les seuils d'alerte si nécessaire</li>
            </ul>

            <p style="margin-top: 20px;">
                Cet email a été envoyé automatiquement par le système de gestion des stocks.<br>
                Pour plus d'informations, connectez-vous à votre interface de gestion.
            </p>
        </div>
    </div>
</body>

</html>