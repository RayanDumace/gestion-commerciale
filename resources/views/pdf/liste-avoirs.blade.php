<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Avoirs</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #1f2937;
            line-height: 1.2;
            padding: 5px;
        }

        .header {
            text-align: center;
            margin-bottom: 6px;
            padding-bottom: 4px;
            border-bottom: 2px solid #dc2626;
        }

        .header h1 {
            font-size: 14px;
            color: #991b1b;
            margin-bottom:  3px;
        }

        .header .date {
            font-size: 8px;
            color: #6b7280;
        }

        /* Note temporaire */
        .note-temporaire {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 3px;
            padding: 5px;
            margin-bottom: 6px;
        }

        .note-temporaire h3 {
            font-size: 8px;
            color: #d97706;
            margin-bottom:  3px;
        }

        .note-temporaire p {
            font-size: 8px;
            color: #1f2937;
            white-space: pre-wrap;
        }

        /* Statistiques */
        .statistiques {
            display: table;
            width: 100%;
            margin-bottom: 6px;
        }

        .stat-box {
            display: table-cell;
            width: 25%;
            padding: 5px;
            text-align: center;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
        }

        .stat-box .label {
            font-size: 8px;
            color: #6b7280;
            margin-bottom: 3px;
        }

        .stat-box .value {
            font-size: 8px;
            font-weight: bold;
            color: #1f2937;
        }

        /* Tableau */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        thead {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: white;
        }

        thead th {
            padding: 2px 1px;
            text-align: left;
            font-size: 8px;
            font-weight: bold;
            border: 1px solid #991b1b;
        }

        tbody tr {
            border-bottom: 1px solid #e5e7eb;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        tbody td {
            padding: 5px;
            font-size: 7px;
            border: 1px solid #e5e7eb;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .badge {
            display: inline-block;
            padding: 1px 3px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: bold;
        }

        .badge-valide {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-en_attente {
            background: #fed7aa;
            color: #9a3412;
        }

        .badge-annule {
            background: #fecaca;
            color: #991b1b;
        }

        /* Totaux finaux */
        .totaux-finaux {
            background: linear-gradient(135deg, #fecaca 0%, #fca5a5 100%);
            border: 1px solid #dc2626;
            border-radius: 3px;
            padding: 5px;
            margin-top:  3px;
        }

        .totaux-finaux h3 {
            font-size: 8px;
            color: #991b1b;
            margin-bottom: 4px;
        }

        .totaux-row {
            display: table;
            width: 100%;
            margin: 3px 0;
        }

        .totaux-label {
            display: table-cell;
            font-size: 8px;
            font-weight: bold;
            color: #991b1b;
            text-align: right;
            padding-right: 15px;
            width: 70%;
        }

        .totaux-value {
            display: table-cell;
            font-size: 8px;
            font-weight: bold;
            color: #1f2937;
            text-align: right;
            width: 30%;
        }

        .total-final {
            font-size: 11px !important;
            color: #991b1b !important;
            padding-top: 5px;
            border-top: 1px solid #dc2626;
        }

        /* Footer */
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7px;
            color: #6b7280;
            padding: 5px;
            border-top: 1px solid #e5e7eb;
        }

        @page { margin: 10mm 25mm 20mm 25mm; } }
        }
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
@endphp

    <!-- En-tête de l'entreprise -->
    @include("pdf.partials.headers.{$modeleHeader}", [
        'entreprise' => $entreprise,
        'document_title' => 'LISTE DES AVOIRS',
        'document_code' => null
    ])

    <!-- En-tête du document -->
    <div class="header">
        <h1>📄 LISTE DES AVOIRS / NOTES DE CRÉDIT</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <!-- Note temporaire (si présente) -->
    @if($note)
    <div class="note-temporaire">
        <h3>📝 NOTE :</h3>
        <p>{{ $note }}</p>
    </div>
    @endif

    <!-- Statistiques -->
    <div class="statistiques">
        <div class="stat-box">
            <div class="label">Total Avoirs</div>
            <div class="value">{{ $statistiques['total'] }}</div>
        </div>
        <div class="stat-box">
            <div class="label">En Attente</div>
            <div class="value" style="color: #d97706;">{{ $statistiques['en_attente'] }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Validés</div>
            <div class="value" style="color: #059669;">{{ $statistiques['valides'] }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Annulés</div>
            <div class="value" style="color: #dc2626;">{{ $statistiques['annules'] }}</div>
        </div>
    </div>

    <!-- Tableau des avoirs -->
    <table>
        <thead>
            <tr>
                <th style="width: 3%;">#</th>
                <th style="width: 12%;">Code Avoir</th>
                <th style="width: 10%;">Date</th>
                <th style="width: 25%;">Client</th>
                <th style="width: 15%;">Facture Réf.</th>
                <th style="width: 15%;">Motif</th>
                <th style="width: 10%;" class="text-right">Montant TTC</th>
                <th style="width: 10%;" class="text-center">Statut</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse($avoirs as $avoir)
            <tr>
                <td class="text-center">{{ $index++ }}</td>
                <td>{{ $avoir->code_avoir }}</td>
                <td>{{ $avoir->date_avoir ? $avoir->date_avoir->format('d/m/Y') : 'N/A' }}</td>
                <td>{{ $avoir->client->nom ?? $avoir->client_id ?? 'N/A' }}</td>
                <td>{{ $avoir->facture_reference ?? 'N/A' }}</td>
                <td>{{ $avoir->motif ?? 'N/A' }}</td>
                <td class="text-right" style="font-weight: bold;">{{ number_format($avoir->montant_ttc ?? 0, 0, ',', ' ') }} FCFA</td>
                <td class="text-center">
                    <span class="badge badge-{{ $avoir->statut }}">
                        {{ ucfirst($avoir->statut) }}
                    </span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px; color: #6b7280;">
                    Aucun avoir trouvé avec les filtres appliqués
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Totaux finaux -->
    <div class="totaux-finaux">
        <h3>💰 TOTAUX (Avoirs validés uniquement)</h3>
        <div class="totaux-row total-final">
            <div class="totaux-label">MONTANT TOTAL DES AVOIRS :</div>
            <div class="totaux-value">{{ number_format($statistiques['montant_total'], 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

