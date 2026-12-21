<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu de paiement fournisseur - {{ $paiement->reference ?? $paiement->id }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; line-height: 1.35; padding: 10px; }
        .title-box { margin: 16px 0; padding: 16px; border-radius: 8px; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border: 1px solid #10b981; text-align: center; }
        .title-box h1 { font-size: 20px; color: #065f46; letter-spacing: 0.5px; }
        .title-box .subtitle { margin-top: 4px; font-size: 9px; color: #047857; }
        .title-box .reference { margin-top: 6px; font-size: 11px; font-weight: bold; color: #065f46; }
        .statut { display: inline-block; margin-top: 8px; padding: 4px 12px; border-radius: 12px; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .statut-en_attente { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
        .statut-valide { background: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .statut-rejete { background: #ffe4e6; color: #9f1239; border: 1px solid #f43f5e; }
        .section { margin-bottom: 12px; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb; }
        .section-title { font-size: 9px; font-weight: bold; color: #10b981; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #d1fae5; }
        .info-table { width: 100%; border-collapse: collapse; }
        .info-table td { padding: 3px 0; vertical-align: top; }
        .info-label { width: 42%; font-size: 8px; font-weight: bold; color: #6b7280; text-transform: uppercase; letter-spacing: 0.3px; }
        .info-value { font-size: 9px; font-weight: bold; color: #1f2937; }
        .montant-box { margin: 14px 0; padding: 18px; text-align: center; border-radius: 10px; background: #d1fae5; border: 1px solid #10b981; }
        .montant-label { font-size: 9px; font-weight: bold; color: #047857; text-transform: uppercase; letter-spacing: 0.8px; }
        .montant-value { margin-top: 6px; font-size: 26px; font-weight: bold; color: #065f46; }
        .montant-devise { font-size: 12px; color: #047857; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td { width: 50%; padding: 0 6px; vertical-align: top; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 10px; font-size: 8px; font-weight: bold; background: #dbeafe; color: #1e40af; }
        .footer { margin-top: 28px; padding-top: 10px; border-top: 1px solid #e5e7eb; text-align: center; font-size: 7.5px; color: #6b7280; }
        .signature { margin-top: 30px; width: 100%; border-collapse: collapse; }
        .signature td { width: 50%; padding: 0 12px; text-align: center; }
        .signature .line { margin-top: 26px; border-top: 1px solid #9ca3af; padding-top: 5px; font-size: 8px; color: #6b7280; }
        @page { margin: 10mm 18mm 18mm 18mm; }
    </style>
</head>
<body>
@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleHeader = $entreprise->modele_header ?? 'classique';
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    if (!in_array($modeleHeader, $headersDisponibles)) {
        $modeleHeader = 'classique';
    }
@endphp

@include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'REÇU DE PAIEMENT FOURNISSEUR', 'document_code' => $paiement->reference ?? 'N° '.$paiement->id])

@php
    $statutPaiement = $paiement->statut ?? 'valide';
    $libellesStatut = [
        'en_attente' => 'En attente de validation',
        'valide' => 'Validé',
        'rejete' => 'Rejeté',
    ];
@endphp

<div class="title-box">
    <h1>REÇU DE PAIEMENT FOURNISSEUR</h1>
    <div class="subtitle">Paiement enregistré le {{ $paiement->date_paiement?->format('d/m/Y') ?? $date_generation->format('d/m/Y') }}</div>
    <div class="reference">{{ $paiement->reference ?: 'PAY-'.$paiement->id }}</div>
    <div class="statut statut-{{ $statutPaiement }}">{{ $libellesStatut[$statutPaiement] ?? ucfirst($statutPaiement) }}</div>
</div>

@if($statutPaiement === 'en_attente')
    <div style="margin-bottom: 12px; padding: 10px 12px; border: 1px solid #f59e0b; border-radius: 8px; background: #fffbeb; color: #92400e; font-size: 9px;">
        Ce paiement est en attente de validation : aucun débit de caisse n’a encore été effectué.
    </div>
@elseif($statutPaiement === 'rejete')
    <div style="margin-bottom: 12px; padding: 10px 12px; border: 1px solid #f43f5e; border-radius: 8px; background: #fff1f2; color: #9f1239; font-size: 9px;">
        Ce paiement a été rejeté{{ $paiement->motif_rejet ? ' : '.$paiement->motif_rejet : '.' }}
    </div>
@endif

<div class="montant-box">
    <div class="montant-label">Montant payé</div>
    <div class="montant-value">{{ number_format((float) $paiement->montant, 0, ',', ' ') }} <span class="montant-devise">FCFA</span></div>
</div>

<table class="grid">
    <tr>
        <td>
            <div class="section">
                <div class="section-title">Fournisseur bénéficiaire</div>
                <table class="info-table">
                    <tr>
                        <td class="info-label">Nom</td>
                        <td class="info-value">{{ $fournisseur?->nom ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Code</td>
                        <td class="info-value">{{ $fournisseur?->code ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Téléphone</td>
                        <td class="info-value">{{ $fournisseur?->telephone ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Email</td>
                        <td class="info-value">{{ $fournisseur?->email ?? '—' }}</td>
                    </tr>
                </table>
            </div>
        </td>
        <td>
            <div class="section">
                <div class="section-title">Détails du paiement</div>
                <table class="info-table">
                    <tr>
                        <td class="info-label">Mode</td>
                        <td class="info-value">{{ ucfirst(str_replace('_', ' ', $paiement->mode_paiement ?? '—')) }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Type</td>
                        <td class="info-value">{{ ucfirst($paiement->type ?? '—') }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Caisse</td>
                        <td class="info-value">{{ $paiement->caisse?->nom_caisse ?? '—' }}</td>
                    </tr>
                    <tr>
                        <td class="info-label">Date</td>
                        <td class="info-value">{{ $paiement->date_paiement?->format('d/m/Y') ?? '—' }}</td>
                    </tr>
                </table>
            </div>
        </td>
    </tr>
</table>

<div class="section">
    <div class="section-title">Ordre d'achat concerné</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Numéro</td>
            <td class="info-value">{{ $ordre?->numero ?? '—' }}</td>
        </tr>
        <tr>
            <td class="info-label">Fournisseur</td>
            <td class="info-value">{{ $fournisseur?->nom ?? '—' }}</td>
        </tr>
        <tr>
            <td class="info-label">Total TTC</td>
            <td class="info-value">{{ number_format((float) ($ordre?->total_ttc ?? 0), 0, ',', ' ') }} FCFA</td>
        </tr>
        <tr>
            <td class="info-label">Reste à payer</td>
            <td class="info-value">{{ number_format((float) ($ordre?->montant_restant ?? 0), 0, ',', ' ') }} FCFA</td>
        </tr>
    </table>
</div>

@if($paiement->notes)
    <div class="section">
        <div class="section-title">Observations</div>
        <div style="font-size: 9px; color: #374151;">{{ $paiement->notes }}</div>
    </div>
@endif

<table class="signature">
    <tr>
        <td>
            <div class="line">Le fournisseur</div>
        </td>
        <td>
            <div class="line">Pour l'entreprise</div>
        </td>
    </tr>
</table>

<div class="footer">
    Document généré le {{ $date_generation->format('d/m/Y à H:i') }} — Reçu {{ $paiement->reference ?: 'PAY-'.$paiement->id }}
</div>
</body>
</html>
