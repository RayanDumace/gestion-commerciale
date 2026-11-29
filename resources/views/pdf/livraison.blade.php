<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon de Livraison - {{ $livraison->code_livraison ?? 'BL' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0; }
        thead { background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); color: white; }
        thead th { padding: 2px 3px; text-align: left; font-size: 7px; font-weight: bold; }
        tbody tr { border-bottom: 1px solid #e5e7eb; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 2px; font-size: 7px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        @page { margin: 10mm 25mm 20mm 25mm; }
    </style>
    <style>
        table.table th, table.table td,
        table.items-table th, table.items-table td {
            text-align: center !important;
            vertical-align: middle !important;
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'BON DE LIVRAISON', 'document_code' => $code_document ?? $livraison->code_livraison, 'entreprise' => $entreprise])

    <div style="margin: 6px 0; padding: 2px 4px; background: #f0fdf4; border-left: 3px solid #16a34a; font-size: 8px; line-height: 1.6;">
        <strong style="color: #15803d;">LIVRAISON N°:</strong> {{ $livraison->code_livraison }} 
        <span style="color: #6b7280;">|</span>
        <strong style="color: #15803d;">Statut:</strong> 
        <span style="font-weight: bold; 
            @if($livraison->statut === 'en_cours' || $livraison->statut === 'en cours') color: #f59e0b;
            @elseif($livraison->statut === 'terminee' || $livraison->statut === 'terminée' || $livraison->statut === 'livree' || $livraison->statut === 'livrée') color: #10b981;
            @elseif($livraison->statut === 'annulee' || $livraison->statut === 'annulée') color: #ef4444;
            @else color: #16a34a;
            @endif">
            {{ strtoupper($livraison->statut ?? 'EN COURS') }}
        </span>
        <span style="color: #6b7280;">|</span>
        <strong style="color: #15803d;">Date:</strong> {{ $livraison->date_livraison ? $livraison->date_livraison->format('d/m/Y') : 'N/A' }}
        @if($livraison->livreur && $livraison->livreur !== 'N/A')
        <span style="color: #6b7280;">|</span>
        <strong style="color: #15803d;">Livreur:</strong> {{ $livraison->livreur }}
        @endif
    </div>

    @if($livraison->commentaire_impression)
    <div style="background: #eff6ff; padding: 5px; margin: 10px 0; border: 1px solid #3b82f6; border-radius: 3px;">
        <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom:  3px;">
            📝 NOTES :
        </div>
        <div style="font-size: 8px; color: #1f2937; line-height:  1.2;">
            {!! $livraison->commentaire_impression !!}
        </div>
    </div>
    @endif

    <div style="margin: 4px 0; padding: 2px 4px; background: #f9fafb; border-left: 3px solid #6b7280; font-size: 8px; line-height: 1.6;">
        <strong style="color: #374151;">Client:</strong> {{ $livraison->client->nom ?? $livraison->client_nom ?? 'N/A' }}
        @if($livraison->client && $livraison->client->adresse)
        <span style="color: #6b7280;">|</span>
        <strong style="color: #374151;">Adresse:</strong> {{ $livraison->client->adresse }}
        @endif
    </div>
    
    @php
        // Récupérer l'adresse et le contact de livraison depuis la livraison ou le bordereau en fallback
        $adresseLivraison = $livraison->adresse_livraison ?? ($livraison->bordereau->adresse_livraison ?? null);
        $contactLivraison = $livraison->contact_livraison ?? ($livraison->bordereau->contact_livraison ?? null);
    @endphp
    @if($adresseLivraison || $contactLivraison)
    <div style="margin: 4px 0; padding: 2px 4px; background: #f0fdf4; border-left: 3px solid #16a34a; font-size: 8px; line-height: 1.6;">
        @if($adresseLivraison)
        <strong style="color: #15803d;">Lieu de livraison:</strong> {{ $adresseLivraison }}
        @endif
        @if($adresseLivraison && $contactLivraison)
        <span style="color: #6b7280;">|</span>
        @endif
        @if($contactLivraison)
        <strong style="color: #15803d;">Contact livraison:</strong> {{ $contactLivraison }}
        @endif
    </div>
    @endif

    <h4 style="margin: 4px 0 3px; color: #16a34a; font-size: 8px; font-weight: bold;">📦 ARTICLES</h4>
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
        <thead>
            <tr style="background-color: #16a34a; color: white;">
                <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 5%;">#</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 55%;">Article</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: center; width: 15%;">Quantité</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $index = 1;
                $articlesLivraison = $livraison->articles ?? $livraison->lignes ?? [];
            @endphp
            @forelse($articlesLivraison as $ligneArticle)
            <tr style="{{ $index % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: center;">{{ $index++ }}</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px;"><strong>{{ $ligneArticle->article->nom ?? $ligneArticle->nom ?? 'N/A' }}</strong></td>
                @php
                    $quantite = $ligneArticle->pivot->quantite ?? $ligneArticle->quantite ?? 0;
                    $typeUnite = \App\Support\DocumentUnitFormatter::type($ligneArticle);
                    $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligneArticle);
                    $quantitePieces = ($typeUnite === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                    $uniteAffichage = \App\Support\DocumentUnitFormatter::unitePourQuantite($ligneArticle, (float) $quantite);
                @endphp
                <td style="padding: 5px; border: 1px solid #000; font-size: 7px; text-align: center; font-weight: bold;">
                    <div>
                        <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                        <span style="font-size: 6px; color: #64748b;">
                            {{ $uniteAffichage }}
                        </span>
                    </div>
                    @if($quantitePieces)
                        <div style="font-size: 5px; color: #94a3b8;">
                            {{ \App\Support\DocumentUnitFormatter::conversion($ligneArticle, (float) $quantite) }}
                        </div>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="4" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun article</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($livraison->commentaire)
    <div style="margin-top: 4px; padding: 4px 6px; background: #f9fafb; border-left: 2px solid #16a34a;">
        <h4 style="font-size: 7px; font-weight: bold; color: #16a34a; margin-bottom: 2px;">📝 Observations</h4>
        <p style="font-size: 7px; color: #4b5563;">{{ $livraison->commentaire }}</p>
    </div>
    @endif

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
