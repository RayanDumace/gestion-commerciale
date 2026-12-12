<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Proforma - {{ $proforma->code_proforma ?? 'PRO' }}</title>
    @include('pdf.partials.styles')
    <style>
        h4 { margin: 12px 0 8px; color: #f59e0b; font-size: 8px; font-weight: bold; }
        .proforma-info-box {
            margin: 10px 0;
            padding: 8px 12px;
            background: #fffbeb;
            border-left: 3px solid #f59e0b;
            font-size: 8px;
            line-height: 1.6;
        }
        .client-info-box {
            margin: 8px 0;
            padding: 8px 12px;
            background: #f9fafb;
            border-left: 3px solid #6b7280;
            font-size: 8px;
            line-height: 1.6;
        }
        .note-box {
            margin: 8px 0;
            padding: 6px 10px;
            background: #fffbeb;
            border: 1px dashed #f59e0b;
            font-size: 7px;
            color: #92400e;
            text-align: center;
        }
        .table-proforma {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #d1d5db;
            margin-top: 12px;
        }
        .table-proforma thead {
            background-color: #f59e0b;
            color: white;
        }
        .table-proforma thead th {
            padding: 5px;
            border: 1px solid #000;
            font-size: 8.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .table-proforma tbody tr {
            background-color: white;
        }
        .table-proforma tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .table-proforma tbody td {
            padding: 2px;
            border: 1px solid #d1d5db;
            font-size: 8px;
        }
        .totaux-table {
            margin-top: 16px;
            width: 40%;
            margin-left: auto;
            border: 1px solid #d1d5db;
            border-collapse: collapse;
        }
        .totaux-row {
            display: table;
            width: 100%;
            margin: 0;
        }
        .totaux-label {
            display: table-cell;
            font-size: 8px;
            font-weight: 600;
            color: #4b5563;
            text-align: right;
            padding: 2px;
            padding-right: 12px;
            width: 70%;
            border-bottom: 1px solid #e5e7eb;
        }
        .totaux-value {
            display: table-cell;
            font-size: 8px;
            font-weight: 600;
            color: #111827;
            text-align: right;
            padding: 2px;
            width: 30%;
            border-bottom: 1px solid #e5e7eb;
        }
        .totaux-row:last-child .totaux-label,
        .totaux-row:last-child .totaux-value {
            border-bottom: none;
        }
        .total-final {
            background-color: #f59e0b;
            color: #ffffff;
        }
        .total-final .totaux-label,
        .total-final .totaux-value {
            color: #ffffff;
            font-size: 8px;
            font-weight: 700;
            padding-top: 4px;
            padding-bottom: 4px;
        }
        .observations-box {
            margin-top: 16px;
            padding: 5px;
            background: #f9fafb;
            border-left: 3px solid #f59e0b;
            font-size: 8px;
            line-height:  1.2;
        }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'PROFORMA', 'document_code' => $code_document ?? $proforma->code_proforma, 'entreprise' => $entreprise])

        <div class="proforma-info-box">
            <strong style="color: #d97706;">PROFORMA N°:</strong> {{ $proforma->code_proforma }} 
            <span style="color: #6b7280;">|</span>
            <strong style="color: #d97706;">Statut:</strong> 
            <span style="font-weight: bold; color: #f59e0b;">{{ strtoupper($proforma->statut ?? 'EN ATTENTE') }}</span>
            <span style="color: #6b7280;">|</span>
            <strong style="color: #d97706;">Date:</strong> {{ $proforma->date_proforma ? (is_string($proforma->date_proforma) ? \Carbon\Carbon::parse($proforma->date_proforma)->format('d/m/Y') : $proforma->date_proforma->format('d/m/Y')) : 'N/A' }}
            <span style="color: #6b7280;">|</span>
            <strong style="color: #d97706;">Validité:</strong> {{ $proforma->date_validite ? (is_string($proforma->date_validite) ? \Carbon\Carbon::parse($proforma->date_validite)->format('d/m/Y') : $proforma->date_validite->format('d/m/Y')) : 'N/A' }}
            @if($proforma->commercial)
            <span style="color: #6b7280;">|</span>
            <strong style="color: #d97706;">Commercial:</strong> {{ $proforma->commercial->nom_complet ?? 'N/A' }}
            @endif
        </div>

        @if($proforma->commentaire_impression)
        <div class="notes-box">
            <div style="font-size: 8px; font-weight: bold; color: #1e40af; margin-bottom: 6px;">
                📝 NOTES :
            </div>
            <div style="font-size: 8px; color: #1f2937; line-height:  1.2;">
                {!! $proforma->commentaire_impression !!}
            </div>
        </div>
        @endif

        <div class="client-info-box">
            <span style="font-size: 15px;">|
                <strong style="color: #374151;">Client:</strong> {{ $proforma->client->nom ?? $proforma->acheteur ?? 'N/A' }}
                @if($proforma->client && $proforma->client->adresse)
                <span style="color: #6b7280;">|</span>
                <strong style="color: #374151;">Adresse:</strong> {{ $proforma->client->adresse }}
                @endif
                @if($proforma->client && $proforma->client->telephone)
                <span style="color: #6b7280;">|</span>
                <strong style="color: #374151;">Tél:</strong> {{ $proforma->client->telephone }}
                @endif
                @if($proforma->client && $proforma->client->nui)
                <span style="color: #6b7280;">|</span>
                <strong style="color: #374151;">NUI:</strong> {{ $proforma->client->nui }}
                @endif
                @if($proforma->client && $proforma->client->rcc)
                <span style="color: #6b7280;">|</span>
                <strong style="color: #374151;">RCC:</strong> {{ $proforma->client->rcc }}
                @endif
            </span>
        </div>

        <div class="note-box">
            <strong>⚠️ Document non valable pour comptabilité</strong> - Offre commerciale à transformer en facture définitive
        </div>

        <h4>📦 ARTICLES</h4>
        <table class="table-proforma">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 45%;">Article</th>
                    <th class="text-center" style="width: 12%;">Qté</th>
                    <th class="text-right" style="width: 18%;">Prix unitaire</th>
                    <th class="text-right" style="width: 20%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @php $index = 1; @endphp
                @forelse(($proforma->lignes ?? []) as $ligne)
                @php
                    $quantite = $ligne->quantite ?? 0;
                    $prixPour = \App\Support\DocumentUnitFormatter::type($ligne);
                    $multiplicateur = \App\Support\DocumentUnitFormatter::multiplicateur($ligne);
                    $quantitePieces = ($prixPour === 'pack' && $multiplicateur > 1) ? ($quantite * $multiplicateur) : null;
                    $totalLigneTtc = (float) ($ligne->total_ligne_ttc ?? 0);
                    $prixUnitaireTtc = (float) $quantite > 0 ? $totalLigneTtc / (float) $quantite : 0;
                    $uniteAffichage = trim((string) ($ligne->unite ?? ''))
                        ?: \App\Support\DocumentUnitFormatter::unitePourQuantite($ligne, (float) $quantite);
                @endphp
                <tr>
                    <td class="text-center">{{ $index++ }}</td>
                    <td><strong>{{ $ligne->nom ?? $ligne->article->nom ?? 'N/A' }}</strong></td>
                    <td class="text-center">
                        <div>
                            <strong>{{ number_format($quantite, 0, ',', ' ') }}</strong>
                            <span style="font-size: 8px; color: #64748b;">
                                {{ $uniteAffichage }}
                            </span>
                        </div>
                        @if($quantitePieces)
                            <div style="font-size: 8px; color: #94a3b8; margin-top: 2px;">
                                {{ \App\Support\DocumentUnitFormatter::conversion($ligne, (float) $quantite) }}
                            </div>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($prixUnitaireTtc, 0, ',', ' ') }} FCFA</td>
                    <td class="text-right" style="font-weight: bold;">{{ number_format($totalLigneTtc, 0, ',', ' ') }} FCFA</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 15px; color: #6b7280;">Aucun article</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <table class="totaux-table">
            <tbody>
                <tr class="totaux-row">
                    <td class="totaux-label">Montant HT:</td>
                    <td class="totaux-value">{{ number_format($proforma->montant_ht ?? $proforma->total_ht ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @if(($proforma->montant_tva ?? 0) > 0)
                <tr class="totaux-row">
                    <td class="totaux-label">TVA:</td>
                    <td class="totaux-value">{{ number_format($proforma->montant_tva ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endif
                @if(($proforma->montant_precompte ?? 0) > 0)
                <tr class="totaux-row">
                    <td class="totaux-label">Précompte:</td>
                    <td class="totaux-value">{{ number_format($proforma->montant_precompte ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endif
                @if(($proforma->remise ?? 0) > 0)
                <tr class="totaux-row">
                    <td class="totaux-label">Remise:</td>
                    <td class="totaux-value">-{{ number_format($proforma->remise, 0, ',', ' ') }} FCFA</td>
                </tr>
                @endif
                <tr class="totaux-row total-final">
                    <td class="totaux-label">MONTANT TTC:</td>
                    <td class="totaux-value">{{ number_format($proforma->montant_ttc ?? $proforma->total_ttc ?? 0, 0, ',', ' ') }} FCFA</td>
                </tr>
            </tbody>
        </table>

        <div class="observations-box" style="margin-top: 8px; font-size: 7px; color: #6b7280;">
            <strong>Montant TTC en lettres :</strong> {{ montant_en_lettres($proforma->montant_ttc ?? $proforma->total_ttc ?? 0) }}
        </div>

        @if($proforma->commentaire)
        <div class="observations-box">
            <strong style="color: #f59e0b;">📝 Observations:</strong><br>
            <span style="color: #4b5563;">{{ $proforma->commentaire }}</span>
        </div>
        @endif


        @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
