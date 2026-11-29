<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Feuille de route - {{ $tournee->code_tournee }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; line-height: 1.3; padding: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 6px 0; }
        th, td { border: 1px solid #d1d5db; padding: 4px 5px; text-align: left; vertical-align: top; }
        thead th { background-color: #1d4ed8; color: #ffffff; font-size: 8px; text-transform: uppercase; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .muted { color: #6b7280; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; background: #e0e7ff; color: #3730a3; font-size: 7px; text-transform: uppercase; }
        .section-title { margin: 12px 0 4px; font-size: 10px; font-weight: bold; color: #1d4ed8; }
        .arret { margin: 10px 0; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; }
        .arret-header { background: #eff6ff; padding: 5px; margin: -8px -8px 6px; border-bottom: 1px solid #cbd5e1; font-weight: bold; color: #1e40af; }
        .info-line { margin: 2px 0; }
        .signature { margin-top: 24px; }
        .signature td { border: none; padding-top: 24px; }
        @page { margin: 10mm 15mm 18mm 15mm; }
    </style>
</head>
<body>
@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleHeader = $entreprise->modele_header ?? 'classique';
    $modeleFooter = $entreprise->modele_footer ?? 'simple';
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (! in_array($modeleHeader, $headersDisponibles)) {
        $modeleHeader = 'classique';
    }
    if (! in_array($modeleFooter, $footersDisponibles)) {
        $modeleFooter = 'simple';
    }
@endphp

@include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'FEUILLE DE ROUTE', 'document_code' => $code_document ?? $tournee->code_tournee, 'entreprise' => $entreprise])

<div style="margin: 6px 0; padding: 4px 6px; background: #eff6ff; border-left: 3px solid #1d4ed8; font-size: 9px;">
    <strong style="color: #1e40af;">TOURNÉE N°:</strong> {{ $tournee->code_tournee }}
    <span class="muted">|</span>
    <strong style="color: #1e40af;">Date:</strong> {{ $tournee->date_tournee?->format('d/m/Y') }}
    <span class="muted">|</span>
    <strong style="color: #1e40af;">Statut:</strong> {{ strtoupper(str_replace('_', ' ', $tournee->statut)) }}
    <span class="muted">|</span>
    <strong style="color: #1e40af;">Livreur:</strong> {{ $tournee->transporteur?->nom ?? 'Non affecté' }}
    <span class="muted">|</span>
    <strong style="color: #1e40af;">Arrêts:</strong> {{ $tournee->livraisons->count() }}
</div>

@if($tournee->observations)
    <div style="margin: 4px 0; padding: 4px 6px; background: #f9fafb; border-left: 3px solid #6b7280;">
        <strong>Observations:</strong> {{ $tournee->observations }}
    </div>
@endif

<div class="section-title">Récapitulatif des arrêts</div>
<table>
    <thead>
        <tr>
            <th class="text-center" style="width: 5%;">#</th>
            <th style="width: 15%;">Livraison</th>
            <th style="width: 15%;">Bordereau</th>
            <th style="width: 22%;">Client</th>
            <th style="width: 23%;">Adresse / Contact</th>
            <th style="width: 10%;">Date prévue</th>
            <th style="width: 10%;">Statut</th>
        </tr>
    </thead>
    <tbody>
        @forelse($tournee->livraisons as $livraison)
            <tr>
                <td class="text-center">{{ $livraison->ordre_tournee ?? $loop->iteration }}</td>
                <td>{{ $livraison->code_livraison }}</td>
                <td>{{ $livraison->bordereau?->numero_bordereau ?? 'N/A' }}</td>
                <td>{{ $livraison->client?->nom ?? 'N/A' }}</td>
                <td>
                    {{ $livraison->adresse_livraison ?? $livraison->bordereau?->adresse_livraison ?? 'N/A' }}
                    @if($livraison->contact_livraison || $livraison->bordereau?->contact_livraison)
                        <br><span class="muted">{{ $livraison->contact_livraison ?? $livraison->bordereau?->contact_livraison }}</span>
                    @endif
                </td>
                <td>{{ $livraison->date_prevue?->format('d/m/Y') ?? 'N/A' }}</td>
                <td><span class="badge">{{ str_replace('_', ' ', $livraison->statut) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center muted">Aucun arrêt.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="section-title">Détail des articles par arrêt</div>

@foreach($tournee->livraisons as $livraison)
    <div class="arret">
        <div class="arret-header">
            Arrêt {{ $livraison->ordre_tournee ?? $loop->iteration }} — {{ $livraison->code_livraison }}
            ({{ $livraison->bordereau?->numero_bordereau ?? 'N/A' }})
        </div>

        <div class="info-line"><strong>Client:</strong> {{ $livraison->client?->nom ?? 'N/A' }}</div>
        <div class="info-line"><strong>Adresse:</strong> {{ $livraison->adresse_livraison ?? $livraison->bordereau?->adresse_livraison ?? 'N/A' }}</div>
        <div class="info-line"><strong>Contact:</strong> {{ $livraison->contact_livraison ?? $livraison->bordereau?->contact_livraison ?? 'N/A' }}</div>

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 6%;">#</th>
                    <th>Article</th>
                    <th class="text-center" style="width: 14%;">Prévu</th>
                    <th class="text-center" style="width: 14%;">Livré</th>
                    <th class="text-center" style="width: 12%;">Unité</th>
                </tr>
            </thead>
            <tbody>
                @forelse($livraison->articles as $ligne)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $ligne->article?->nom ?? 'N/A' }}</td>
                        <td class="text-center">{{ $ligne->quantite }}</td>
                        <td class="text-center">{{ $ligne->quantite_livree ?? '—' }}</td>
                        <td class="text-center">{{ $ligne->type_unite === 'pack' ? ($ligne->conditionnement ?? 'Pack') : 'Pièce' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center muted">Aucun article.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if($livraison->rapport_livraison)
            <div style="margin-top: 5px;"><strong>Rapport:</strong> {{ $livraison->rapport_livraison }}</div>
        @endif
        @if($livraison->receptionnaire)
            <div><strong>Réceptionnaire:</strong> {{ $livraison->receptionnaire }}</div>
        @endif

        <table class="signature">
            <tr>
                <td style="width: 50%;">Signature du livreur: ______________________</td>
                <td style="width: 50%;">Signature du client: ______________________</td>
            </tr>
        </table>
    </div>
@endforeach

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
