<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bordereau de Retour - {{ $retour->code_retour ?? 'BR' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 4px 0; }
        thead { background: #2563eb; color: white; }
        thead th { padding: 3px; text-align: left; font-size: 7px; font-weight: bold; }
        tbody td { padding: 3px; font-size: 7px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        tbody tr:nth-child(even) { background-color: #f9fafb; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 1px 4px; border-radius: 3px; font-size: 7px; font-weight: bold; }
        @page { margin: 10mm 20mm 20mm 20mm; }
    </style>
</head>
<body>
@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleHeader = $entreprise->modele_header ?? 'classique';
    $modeleFooter = $entreprise->modele_footer ?? 'simple';
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (!in_array($modeleHeader, $headersDisponibles)) { $modeleHeader = 'classique'; }
    if (!in_array($modeleFooter, $footersDisponibles)) { $modeleFooter = 'simple'; }
@endphp

@include("pdf.partials.headers.{$modeleHeader}", ['document_title' => 'BORDEREAU DE RETOUR LOCATION', 'document_code' => $code_document ?? $retour->code_retour, 'entreprise' => $entreprise])

<div style="margin: 6px 0; padding: 4px; background: #f0f9ff; border-left: 3px solid #2563eb; font-size: 8px; line-height: 1.7;">
    <strong style="color:#1e40af;">RETOUR N°:</strong> {{ $retour->code_retour }}
    <span style="color:#6b7280;">|</span>
    <strong style="color:#1e40af;">Location:</strong> {{ $location->code_location ?? 'N/A' }}
    <span style="color:#6b7280;">|</span>
    <strong style="color:#1e40af;">Date retour:</strong> {{ optional($retour->date_retour)->format('d/m/Y H:i') }}
    <span style="color:#6b7280;">|</span>
    <strong style="color:#1e40af;">Type:</strong> {{ strtoupper($retour->type_retour ?? 'PARTIEL') }}
    <span style="color:#6b7280;">|</span>
    <strong style="color:#1e40af;">Statut:</strong> {{ strtoupper($retour->statut ?? 'N/A') }}
</div>

<div style="margin: 4px 0; padding: 4px; background: #f9fafb; border-left: 3px solid #6b7280; font-size: 8px; line-height: 1.7;">
    <strong>Client:</strong> {{ $location->client->nom ?? $location->client_detail ?? 'Client comptoir' }}
    @if($location->lieu_nom || $location->adresse_location)
        <span style="color:#6b7280;">|</span>
        <strong>Lieu:</strong> {{ trim(($location->lieu_nom ? $location->lieu_nom.' - ' : '').($location->adresse_location ?? ''), ' -') }}
    @endif
    @if($retour->receptionnePar)
        <span style="color:#6b7280;">|</span>
        <strong>Réceptionné par:</strong> {{ $retour->receptionnePar->name ?? '' }}
    @endif
</div>

@if($retour->empechement_type)
<div style="margin: 4px 0; padding: 4px; background: #fffbeb; border: 1px solid #f59e0b; font-size: 8px;">
    <strong style="color:#92400e;">Empêchement:</strong> {{ $retour->empechement_type }}
    @if((float)$retour->jours_prolongation_empechement > 0)
        — Prolongation demandée: {{ rtrim(rtrim(number_format((float)$retour->jours_prolongation_empechement, 2, ',', ' '), '0'), ',') }} jour(s)
    @endif
    @if($retour->empechement_details)
        <div style="margin-top:2px; color:#78350f;">{{ $retour->empechement_details }}</div>
    @endif
</div>
@endif

@if($retour->rapport_reception)
<div style="margin: 4px 0; padding: 4px; background: #eff6ff; border: 1px solid #93c5fd; font-size: 8px;">
    <strong style="color:#1e40af;">Rapport de réception:</strong>
    <div style="margin-top:2px;">{{ $retour->rapport_reception }}</div>
</div>
@endif

<h4 style="margin: 6px 0 3px; color: #2563eb; font-size: 8px; font-weight: bold;">DÉTAIL DES ARTICLES RETOURNÉS</h4>
<table>
    <thead>
        <tr>
            <th style="width:4%;">#</th>
            <th style="width:28%;">Article</th>
            <th style="width:10%;" class="text-center">Attendu</th>
            <th style="width:10%;" class="text-center">Retourné OK</th>
            <th style="width:10%;" class="text-center">Endommagé</th>
            <th style="width:10%;" class="text-center">Perdu</th>
            <th style="width:12%;">État</th>
            <th style="width:16%;">Décision / Observation</th>
        </tr>
    </thead>
    <tbody>
        @forelse($retour->lignes as $i => $ligne)
        <tr>
            <td class="text-center">{{ $i + 1 }}</td>
            <td><strong>{{ $ligne->nom }}</strong></td>
            <td class="text-center">{{ rtrim(rtrim(number_format((float)$ligne->qte_attendue, 2, ',', ' '), '0'), ',') }}</td>
            <td class="text-center">{{ rtrim(rtrim(number_format((float)$ligne->qte_retournee, 2, ',', ' '), '0'), ',') }}</td>
            <td class="text-center" style="{{ (float)$ligne->qte_endommagee > 0 ? 'color:#b45309;font-weight:bold;' : '' }}">{{ rtrim(rtrim(number_format((float)$ligne->qte_endommagee, 2, ',', ' '), '0'), ',') }}</td>
            <td class="text-center" style="{{ (float)$ligne->qte_perdue > 0 ? 'color:#dc2626;font-weight:bold;' : '' }}">{{ rtrim(rtrim(number_format((float)$ligne->qte_perdue, 2, ',', ' '), '0'), ',') }}</td>
            <td>{{ $ligne->etat ?? '—' }}</td>
            <td>
                {{ $ligne->decision ?? '—' }}
                @if($ligne->commentaire)
                    <div style="color:#6b7280;">{{ $ligne->commentaire }}</div>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center" style="padding:12px;">Aucune ligne</td></tr>
        @endforelse
    </tbody>
</table>

@if($retour->has_anomalie)
<div style="margin-top: 6px; padding: 4px; background: #fef2f2; border: 1px solid #fca5a5; font-size: 8px;">
    <strong style="color:#dc2626;">Anomalie signalée:</strong>
    <div style="margin-top:2px;">{{ $retour->anomalie_details ?: 'Anomalie constatée lors de la réception.' }}</div>
    <div style="margin-top:2px; color:#7f1d1d;">Aucune facture d'anomalie n'est générée automatiquement. Une facturation explicite est requise.</div>
</div>
@endif

<div style="margin-top: 20px; page-break-inside: avoid;">
    <table style="width:100%; border-collapse: collapse;">
        <tr>
            <td style="width:50%; padding:4px; vertical-align:top; border:1px solid #d1d5db;">
                <div style="text-align:center;">
                    <div style="font-size:8px; font-weight:bold; color:#1e40af; margin-bottom:40px;">REMISE PAR LE CLIENT / BÉNÉFICIAIRE</div>
                    <div style="border-top:1px solid #1f2937; padding-top:4px; font-size:7px; color:#6b7280;">Signature</div>
                </div>
            </td>
            <td style="width:50%; padding:4px; vertical-align:top; border:1px solid #d1d5db; border-left:none;">
                <div style="text-align:center;">
                    <div style="font-size:8px; font-weight:bold; color:#1e40af; margin-bottom:40px;">RÉCEPTIONNÉ PAR L'ENTREPRISE</div>
                    <div style="border-top:1px solid #1f2937; padding-top:4px; font-size:7px; color:#6b7280;">Signature / Cachet</div>
                </div>
            </td>
        </tr>
    </table>
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>