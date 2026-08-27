<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bordereau de Livraison - {{ $bordereau->numero_bordereau ?? 'BL' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0; }
        thead { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; }
        thead th { padding: 2px 3px; text-align: left; font-size: 7px; font-weight: bold; }
        tbody tr { border-bottom: 1px solid #e5e7eb; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        tbody td { padding: 2px; font-size: 7px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'BORDEREAU DE LIVRAISON', 'document_code' => $code_document ?? $bordereau->numero_bordereau, 'entreprise' => $entreprise])

    <div style="margin: 6px 0; padding: 2px 4px; background: #f0f9ff; border-left: 3px solid #3b82f6; font-size: 8px; line-height: 1.6;">
        <strong style="color: #1e40af;">BORDEREAU N°:</strong> {{ $bordereau->numero_bordereau }} 
        <span style="color: #6b7280;">|</span>
        <strong style="color: #1e40af;">Statut:</strong> 
        <span style="font-weight: bold; 
            @if($bordereau->statut === 'brouillon') color: #f59e0b;
            @elseif($bordereau->statut === 'validé' || $bordereau->statut === 'livre') color: #10b981;
            @elseif($bordereau->statut === 'annulé') color: #ef4444;
            @else color: #3b82f6;
            @endif">
            {{ strtoupper($bordereau->statut ?? 'N/A') }}
            </span>
        <span style="color: #6b7280;">|</span>
        <strong style="color: #1e40af;">Date:</strong> {{ $bordereau->date_bordereau ? $bordereau->date_bordereau->format('d/m/Y') : 'N/A' }}
        @if($bordereau->livreur && $bordereau->livreur !== 'N/A')
        <span style="color: #6b7280;">|</span>
        <strong style="color: #1e40af;">Livreur:</strong> {{ $bordereau->livreur }}
        @endif
        @if($bordereau->transporteur)
        <span style="color: #6b7280;">|</span>
        <strong style="color: #1e40af;">Transporteur:</strong> {{ $bordereau->transporteur->nom }}
        @endif
    </div>

    @if($bordereau->commentaire_impression)
    <div style="background: #eff6ff; padding: 5px; margin: 10px 0; border: 1px solid #3b82f6; border-radius: 3px;">
        <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom:  3px;">
            📝 NOTES :
        </div>
        <div style="font-size: 8px; color: #1f2937; line-height:  1.2;">
            {!! $bordereau->commentaire_impression !!}
        </div>
    </div>
    @endif

    <div style="margin: 4px 0; padding: 2px 4px; background: #f9fafb; border-left: 3px solid #6b7280; font-size: 8px; line-height: 1.6;">
        <strong style="color: #374151;">Client:</strong> 
        @if($bordereau->client)
            {{ $bordereau->client->nom }}
        @elseif($bordereau->factureVenteDirecte && $bordereau->factureVenteDirecte->acheteur)
            {{ $bordereau->factureVenteDirecte->acheteur }}
        @else
            Client comptoir
        @endif
        @if($bordereau->adresse_livraison)
        <span style="color: #6b7280;">|</span>
        <strong style="color: #374151;">Adresse livraison:</strong> {{ $bordereau->adresse_livraison }}
        @endif
        @if($bordereau->contact_livraison)
        <span style="color: #6b7280;">|</span>
        <strong style="color: #374151;">Contact:</strong> {{ $bordereau->contact_livraison }}
        @endif
    </div>

    <h4 style="margin: 4px 0 3px; color: #3b82f6; font-size: 8px; font-weight: bold;">📦 ARTICLES LIVRÉS</h4>
    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
        <thead>
            <tr style="background-color: #3b82f6; color: white;">
                <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 5%;">#</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 50%;">Article</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; text-align: center; width: 15%;">Qté Livrée</th>
                <th style="padding: 5px; border: 1px solid #000; font-size: 8px; font-weight: bold; width: 30%;">Conditionnement</th>
            </tr>
        </thead>
        <tbody>
            @php $index = 1; @endphp
            @forelse(($bordereau->articles ?? $bordereau->lignes ?? []) as $ligne)
            <tr style="{{ $index % 2 == 0 ? 'background-color: #f9fafb;' : 'background-color: white;' }}">
                @php
                    $typeUnite = $ligne->type_unite ?? $ligne->pivot->type_unite ?? null;
                    $ligneConditionnement = $ligne->conditionnement ?? $ligne->pivot->conditionnement ?? null;
                    $articleConditionnement = $ligne->article->conditionnement ?? $ligneConditionnement ?? null;
                    $packSize = null;

                    if ($articleConditionnement && preg_match('/P(\d+)/i', $articleConditionnement, $matches)) {
                        $packSize = (int) $matches[1];
                    }

                    if ($typeUnite === 'piece') {
                        $conditionnementLibelle = 'Pièce';
                    } elseif ($typeUnite === 'pack') {
                        $conditionnementLibelle = 'Pack de ' . number_format($packSize ?? 24, 0, ',', ' ');
                    } elseif ($packSize) {
                        $conditionnementLibelle = 'Pack de ' . number_format($packSize, 0, ',', ' ');
                    } elseif ($articleConditionnement) {
                        $conditionnementLibelle = strtoupper($articleConditionnement);
                    } else {
                        $conditionnementLibelle = '-';
                    }
                @endphp
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: center; font-weight: bold;">{{ $index }}</td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px;"><strong>{{ $ligne->article->nom ?? $ligne->designation ?? 'N/A' }}</strong></td>
                @php
                    $quantite = $ligne->quantite_commande ?? $ligne->quantite ?? 0;
                    $prixPour = $ligne->prix_pour ?? $typeUnite ?? 'pack';
                    $multiplicateur = floatval($ligne->multiplicateur ?? ($packSize ?? 24));
                    $quantitePieces = ($prixPour === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                @endphp
                <td style="padding: 5px; border: 1px solid #000; font-size: 8px; text-align: center; font-weight: bold;">
                    <div>
                        <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                        <span style="font-size: 7px; color: #64748b;">
                            {{ $prixPour === 'pack' ? ' pack' : ' pièce' }}{{ $quantite > 1 ? 's' : '' }}
                        </span>
                    </div>
                    @if($quantitePieces)
                        <div style="font-size: 6px; color: #94a3b8;">
                            ({{ number_format($quantitePieces, 0, ',', ' ') }} pièces)
                        </div>
                    @endif
                </td>
                <td style="padding: 5px; border: 1px solid #000; font-size: 7px;">{{ $conditionnementLibelle }}</td>
            </tr>
            @php $index++; @endphp
            @empty
            <tr><td colspan="4" style="text-align: center; padding: 20px; border: 1px solid #000;">Aucun article</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($bordereau->commentaire)
    <div style="margin-top: 4px; padding: 4px 6px; background: #f9fafb; border-left: 2px solid #3b82f6;">
        <h4 style="font-size: 7px; font-weight: bold; color: #3b82f6; margin-bottom: 2px;">📝 Observations</h4>
        <p style="font-size: 7px; color: #4b5563;">{{ $bordereau->commentaire }}</p>
    </div>
    @endif

    <!-- Zones de décharge -->
    <div style="margin-top: 20px; page-break-inside: avoid;">
        <h4 style="margin: 10px 0 8px; color: #3b82f6; font-size: 8px; font-weight: bold; text-align: center; border-bottom: 2px solid #3b82f6; padding-bottom: 4px;">
            📋 DÉCHARGE DE LIVRAISON
        </h4>
        
        <table style="width: 100%; border-collapse: collapse; margin-top: 4px;">
            <tr>
                <!-- Colonne gauche : Livreur -->
                <td style="width: 50%; padding: 2px; vertical-align: top; border: 1px solid #d1d5db;">
                    <div style="text-align: center;">
                        <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom: 6px;">
                            LIVREUR / TRANSPORTEUR
                        </div>
                        <div style="margin-top: 50px; border-top: 1px solid #1f2937; padding-top: 5px;">
                            <div style="font-size: 7px; color: #6b7280; margin-bottom: 3px;">Signature</div>
                            <div style="font-size: 7px; color: #6b7280; margin-top: 4px;">
                                @if($bordereau->transporteur)
                                    {{ $bordereau->transporteur->nom }}
                                @else
                                    Nom du livreur
                                @endif
                            </div>
                        </div>
                        <div style="margin-top: 6px; font-size: 7px; color: #6b7280;">
                            Date: ___________________
                        </div>
                    </div>
                </td>
                
                <!-- Colonne droite : Client -->
                <td style="width: 50%; padding: 2px; vertical-align: top; border: 1px solid #d1d5db; border-left: none;">
                    <div style="text-align: center;">
                        <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom: 6px;">
                            CLIENT / BÉNÉFICIAIRE
                        </div>
                        <div style="margin-top: 50px; border-top: 1px solid #1f2937; padding-top: 5px;">
                            <div style="font-size: 7px; color: #6b7280; margin-bottom: 3px;">Signature et cachet</div>
                            <div style="font-size: 7px; color: #6b7280; margin-top: 4px;">
                                @if($bordereau->client)
                                    {{ $bordereau->client->nom }}
                                @elseif($bordereau->factureVenteDirecte && $bordereau->factureVenteDirecte->acheteur)
                                    {{ $bordereau->factureVenteDirecte->acheteur }}
                                @else
                                    Nom du client
                                @endif
                            </div>
                        </div>
                        <div style="margin-top: 6px; font-size: 7px; color: #6b7280;">
                            Date de réception: ___________________
                        </div>
                    </div>
                </td>
            </tr>
        </table>
        
        <!-- Zone d'observations de réception -->
        <div style="margin-top:  3px; padding: 2px; border: 1px solid #d1d5db; background-color: #f9fafb;">
            <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom: 4px;">
                📝 OBSERVATIONS DE RÉCEPTION :
            </div>
            <div style="min-height: 40px; border: 1px dashed #9ca3af; padding: 2px; font-size: 7px; color: #6b7280;">
                <div style="margin-bottom: 3px;">État des articles : ☐ Conforme  ☐ Non conforme</div>
                <div style="margin-bottom: 3px;">Quantité : ☐ Complète  ☐ Partielle  ☐ Manquante</div>
                <div>Remarques : _________________________________________________________</div>
                <div style="margin-top:  3px;">_________________________________________________________</div>
            </div>
        </div>
        
        <!-- Confirmation de réception -->
        <div style="margin-top:  3px; padding: 2px; background: #fef3c7; border: 1px solid #f59e0b; text-align: center;">
            <p style="font-size: 7px; color: #92400e; margin: 0;">
                <strong>Je soussigné(e) certifie avoir reçu les articles ci-dessus en bon état et conformes à la commande.</strong>
            </p>
        </div>
    </div>

    @include('pdf.partials.sales-filled-fields', ['document' => $bordereau])

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
