<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Livraisons</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header { text-align: center; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #16a34a; }
        .header h1 { font-size: 14px; color: #15803d; margin-bottom:  3px; }
        .header .date { font-size: 8px; color: #6b7280; }
        .note-temporaire { background: #fef3c7; border: 1px solid #f59e0b; border-radius: 3px; padding: 5px; margin-bottom: 6px; }
        .note-temporaire h3 { font-size: 8px; color: #d97706; margin-bottom:  3px; }
        .note-temporaire p { font-size: 8px; color: #1f2937; white-space: pre-wrap; }
        .statistiques { display: table; width: 100%; margin-bottom: 6px; }
        .stat-box { display: table-cell; width: 25%; padding: 5px; text-align: center; border: 1px solid #e5e7eb; background: #f9fafb; }
        .stat-box .label { font-size: 8px; color: #6b7280; margin-bottom: 3px; }
        .stat-box .value { font-size: 8px; font-weight: bold; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; border: 1px solid #000; }
        thead { background: #16a34a; color: white; }
        thead th { padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #000; }
        tbody tr { border-bottom: 1px solid #000; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 5px; font-size: 7px; border: 1px solid #000; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 1px 3px; border-radius: 3px; font-size: 7px; font-weight: bold; }
        .badge-en_preparation { background: #fed7aa; color: #9a3412; }
        .badge-en_cours { background: #bfdbfe; color: #1e40af; }
        .badge-complete { background: #d1fae5; color: #065f46; }
        .badge-terminee { background: #d1fae5; color: #065f46; }
        .badge-annule { background: #fecaca; color: #991b1b; }
        .badge-annulee { background: #fecaca; color: #991b1b; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 7px; color: #6b7280; padding: 5px; border-top: 1px solid #e5e7eb; }
        @page { margin: 10mm 25mm 20mm 25mm; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'LISTE DES LIVRAISONS', 'document_code' => null])

    <div class="header">
        <h1>🚚 LISTE DES LIVRAISONS</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    @if($note)
    <div class="note-temporaire">
        <h3>📝 NOTE :</h3>
        <p>{{ $note }}</p>
    </div>
    @endif

    <div class="statistiques">
        <div class="stat-box">
            <div class="label">Total Livraisons</div>
            <div class="value">{{ $statistiques['total'] }}</div>
        </div>
        <div class="stat-box">
            <div class="label">En Préparation</div>
            <div class="value" style="color: #d97706;">{{ $statistiques['en_preparation'] }}</div>
        </div>
        <div class="stat-box">
            <div class="label">En Cours</div>
            <div class="value" style="color: #2563eb;">{{ $statistiques['en_cours'] }}</div>
        </div>
        <div class="stat-box">
            <div class="label">Terminées</div>
            <div class="value" style="color: #059669;">{{ $statistiques['terminee'] }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 3%; padding: 2px 1px; text-align: center; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">#</th>
                <th style="width: 15%; padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">Code Livraison</th>
                <th style="width: 15%; padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">Bordereau</th>
                <th style="width: 10%; padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">Date</th>
                <th style="width: 20%; padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">Client</th>
                <th style="width: 12%; padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">Transporteur</th>
                <th style="width: 12%; padding: 2px 1px; text-align: left; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">Date Prévue</th>
                <th style="width: 13%; padding: 2px 1px; text-align: center; font-size: 8px; font-weight: bold; border: 1px solid #000; background: #16a34a; color: white;">Statut</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse($livraisons as $livraison)
            <tr>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000; text-align: center;">{{ $index++ }}</td>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000;">{{ $livraison->code_livraison }}</td>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000;">{{ $livraison->bordereau->numero_bordereau ?? 'N/A' }}</td>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000;">{{ $livraison->date_livraison ? $livraison->date_livraison->format('d/m/Y') : 'N/A' }}</td>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000;">{{ $livraison->client->nom ?? 'N/A' }}</td>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000;">{{ $livraison->transporteur->nom ?? 'N/A' }}</td>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000;">{{ $livraison->date_prevue ? $livraison->date_prevue->format('d/m/Y') : 'N/A' }}</td>
                <td style="padding: 5px; font-size: 7px; border: 1px solid #000; text-align: center;">
                    <span style="display: inline-block; padding: 1px 3px; border-radius: 3px; font-size: 7px; font-weight: bold; {{ $livraison->statut === 'terminee' ? 'background: #d1fae5; color: #065f46;' : ($livraison->statut === 'annulee' ? 'background: #fecaca; color: #991b1b;' : 'background: #fed7aa; color: #9a3412;') }}">
                        {{ ucfirst(str_replace('_', ' ', $livraison->statut)) }}
                    </span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px; color: #6b7280;">
                    Aucune livraison trouvée avec les filtres appliqués
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

