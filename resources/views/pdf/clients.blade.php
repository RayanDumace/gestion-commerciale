<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Clients - ExcelTax Safe X-I</title>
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
            padding: 10px;
        }

        .stats-container {
            display: table;
            width: 100%;
            margin-bottom: 12px;
            border-collapse: separate;
            border-spacing: 4px 0;
        }

        .stat-box {
            display: table-cell;
            width: 20%;
            padding: 5px;
            text-align: center;
            border-radius: 3px;
            border: 1px solid;
        }

        .stat-box.blue {
            background: #dbeafe;
            border-color: #2563eb;
        }

        .stat-box.green {
            background: #dcfce7;
            border-color: #16a34a;
        }

        .stat-box.purple {
            background: #f3e8ff;
            border-color: #a855f7;
        }

        .stat-box.orange {
            background: #fed7aa;
            border-color: #f97316;
        }

        .stat-value {
            font-size: 14px;
            font-weight: bold;
            display: block;
            margin-bottom: 2px;
        }

        .stat-box.blue .stat-value { color: #2563eb; }
        .stat-box.green .stat-value { color: #16a34a; }
        .stat-box.purple .stat-value { color: #a855f7; }
        .stat-box.orange .stat-value { color: #f97316; }

        .stat-label {
            font-size: 8px;
            color: #6b7280;
            font-weight: 600;
        }

        .section-title {
            background: #f8fafc;
            padding: 3px 5px;
            margin-bottom: 4px;
            border-left: 3px solid #2563eb;
            font-size: 8px;
            font-weight: bold;
            color: #1e40af;
            text-transform: uppercase;
        }

        .page-break {
            page-break-before: always;
        }

        @page { margin: 10mm 25mm 20mm 25mm; }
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

    <!-- En-tête standardisé -->
    @include("pdf.partials.headers.{$modeleHeader}", [
        'document_title' => 'LISTE DES CLIENTS',
        'document_code' => $code_document ?? 'EXPORT-CLIENTS-' . date('Ymd')
    , 'entreprise' => $entreprise])

    <!-- Statistiques -->
    <div class="stats-container">
        <div class="stat-box blue">
            <span class="stat-value">{{ $stats['total'] }}</span>
            <span class="stat-label">Total Clients</span>
        </div>
        <div class="stat-box green">
            <span class="stat-value">{{ $stats['societe'] }}</span>
            <span class="stat-label">Sociétés</span>
        </div>
        <div class="stat-box purple">
            <span class="stat-value">{{ $stats['commercial'] }}</span>
            <span class="stat-label">Commerciaux</span>
        </div>
        <div class="stat-box orange">
            <span class="stat-value">{{ $stats['comptoire'] }}</span>
            <span class="stat-label">Comptoir</span>
        </div>
        <div class="stat-box blue">
            <span class="stat-value">{{ $stats['export'] }}</span>
            <span class="stat-label">Export</span>
        </div>
    </div>

    <!-- Titre de section -->
    <div class="section-title">
        Liste Détaillée des Clients ({{ $clients->count() }} clients)
    </div>

    <!-- Tableau des clients - Version optimisée -->
    <div style="margin: 0 5px 5px 5px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
            <thead>
                <tr style="background-color: #2563eb; color: white;">
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 35%;">Nom</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Type</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 18%;">Téléphone</th>
                    <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 35%;">Adresse</th>
                </tr>
            </thead>
            <tbody>
                @foreach($clients as $index => $client)
                @if($index > 0 && $index % 30 == 0)
                </tbody>
            </table>
        </div>
        
        <!-- Saut de page pour les grandes listes -->
        <div class="page-break"></div>
        
        <!-- Nouvelle en-tête de tableau -->
        <div style="margin: 0 5px 5px 5px;">
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
                <thead>
                    <tr style="background-color: #2563eb; color: white;">
                        <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 35%;">Nom</th>
                        <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 12%;">Type</th>
                        <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 18%;">Téléphone</th>
                        <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 35%;">Adresse</th>
                    </tr>
                </thead>
                <tbody>
                @endif
                <tr style="{{ $index % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                    <td style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold;">
                        {{ $client->nom ?? 'N/A' }}
                        @if($client->categorie === 'export')
                            <span style="padding: 1px 3px; border-radius: 3px; font-size: 6px; font-weight: bold; background: #dbeafe; color: #1e40af; margin-left: 3px;">EXP</span>
                        @endif
                    </td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">
                        @if($client->type === 'societe')
                            <span style="padding: 2px 4px; border-radius: 3px; font-size: 7px; font-weight: bold; background: #dbeafe; color: #1e40af;">Sté</span>
                        @elseif($client->type === 'commercial')
                            <span style="padding: 2px 4px; border-radius: 3px; font-size: 7px; font-weight: bold; background: #f3e8ff; color: #7c3aed;">Com</span>
                        @else
                            <span style="padding: 2px 4px; border-radius: 3px; font-size: 7px; font-weight: bold; background: #fed7aa; color: #92400e;">Cpt</span>
                        @endif
                    </td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $client->telephone ?? 'N/A' }}</td>
                    <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ \Illuminate\Support\Str::limit($client->adresse ?? 'N/A', 60) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    
    @if($clients->count() == 0)
    <div style="text-align: center; padding: 20px; color: #666;">
        <p style="font-size: 8px;">Aucun client trouvé</p>
    </div>
    @else
    <div style="margin: 5px; text-align: center; padding: 5px; color: #2563eb; font-size: 8px; background: #f0f9ff; border-radius: 3px; border-left: 2px solid #2563eb;">
        <p><strong>Total : {{ $clients->count() }} clients</strong></p>
    </div>
    @endif

    <!-- Pied de page standardisé -->
    @include("pdf.partials.footers.{$modeleFooter}", [
        'document_code' => $code_document ?? 'EXPORT-CLIENTS-' . date('Ymd')
    ])
</body>
</html>

