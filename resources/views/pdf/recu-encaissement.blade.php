<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu {{ $isEncaissement ?? true ? 'd\'Encaissement' : 'de Décaissement' }} - {{ $mouvement->reference ?? $mouvement->id }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header-title { text-align: center; margin: 15px 0; padding: 15px; border-radius: 3px; }
        .header-title.encaissement { background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 1px solid #10b981; }
        .header-title.decaissement { background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); border: 1px solid #ef4444; }
        .header-title h1 { font-size: 20px; margin-bottom:  3px; }
        .header-title.encaissement h1 { color: #065f46; }
        .header-title.decaissement h1 { color: #991b1b; }
        .header-title .date { font-size: 8px; color: #6b7280; }
        .section { margin-bottom: 12px; padding: 5px; border: 1px solid #e5e7eb; border-radius: 3px; background: #f9fafb; }
        .section-title { font-size: 8px; font-weight: bold; margin-bottom: 4px; padding-bottom: 5px; border-bottom: 2px solid; }
        .section-title.encaissement { color: #10b981; border-bottom-color: #10b981; }
        .section-title.decaissement { color: #ef4444; border-bottom-color: #ef4444; }
        table { width: 100%; border-collapse: collapse; }
        .info-table { width: 100%; margin: 4px 0; }
        .info-table td { padding: 2px 0; }
        .info-label { font-size: 8px; font-weight: bold; color: #6b7280; width: 40%; }
        .info-value { font-size: 8px; color: #1f2937; font-weight: bold; }
        .grid-table { width: 100%; border-collapse: collapse; }
        .col-50 { width: 50%; padding: 0 5px; vertical-align: top; }
        .montant-box { padding: 12px; margin: 8px 0; border-radius: 6px; text-align: center; border: 1px solid; }
        .montant-box.principal.encaissement { background: #d1fae5; border-color: #10b981; }
        .montant-box.principal.decaissement { background: #fee2e2; border-color: #ef4444; }
        .montant-label { font-size: 8px; color: #6b7280; margin-bottom:  3px; }
        .montant-value { font-size: 20px; font-weight: bold; }
        .montant-value.encaissement { color: #065f46; }
        .montant-value.decaissement { color: #991b1b; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 8px; font-weight: bold; }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 7px; color: #6b7280; padding: 5px; border-top: 1px solid #e5e7eb; }
        @page { margin: 10mm 25mm 20mm 25mm; }
        .highlight-box { background: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; padding: 5px; margin: 10px 0; }
        .signature-area { margin-top: 30px; padding-top: 15px; border-top: 1px solid #e5e7eb; }
        .signature-table { width: 100%; border-collapse: collapse; }
        .signature-box { width: 50%; padding: 0 10px; vertical-align: top; }
        .decharge-section { margin-top: 20px; padding-top: 15px; border-top: 2px solid #e5e7eb; }
        .decharge-title { font-size: 9px; font-weight: bold; color: #374151; margin-bottom: 15px; text-align: center; }
        .decharge-box { padding: 10px; border: 1px solid #d1d5db; border-radius: 4px; background: #f9fafb; margin-bottom: 15px; }
        .decharge-label { font-size: 8px; font-weight: bold; color: #6b7280; margin-bottom: 8px; }
        .decharge-signature-line { border-top: 1px solid #1f2937; width: 100%; margin-top: 30px; padding-top: 5px; }
        .decharge-signature-text { font-size: 7px; color: #6b7280; text-align: center; }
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

@php
    $isEncaissement = $isEncaissement ?? in_array($mouvement->type_mouvement, ['encaissement', 'entree']);
    $typeLabel = $isEncaissement ? 'ENCAISSEMENT' : 'DÉCAISSEMENT';
    $typeIcon = $isEncaissement ? '💰' : '💸';
    $typeClass = $isEncaissement ? 'encaissement' : 'decaissement';
@endphp

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'REÇU ' . $typeLabel, 'document_code' => $mouvement->reference ?? 'N° ' . $mouvement->id])

    <div class="header-title {{ $typeClass }}">
        <h1>{{ $typeIcon }} REÇU {{ $typeLabel }}</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <!-- Montant -->
    <div class="section">
        <div class="montant-box principal {{ $typeClass }}">
            <div class="montant-label">MONTANT {{ $isEncaissement ? 'ENCAISSÉ' : 'DÉCAISSÉ' }}</div>
            <div class="montant-value {{ $typeClass }}">{{ number_format($mouvement->montant, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    <!-- Informations du mouvement -->
    <div class="section">
        <div class="section-title {{ $typeClass }}">💳 INFORMATIONS {{ $typeLabel }}</div>
        <table class="grid-table">
            <tr>
                <td class="col-50">
                    <table class="info-table">
                        <tr>
                            <td class="info-label">Référence :</td>
                            <td class="info-value" style="font-family: monospace; color: #2563eb;">{{ $mouvement->reference ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Date d'opération :</td>
                            <td class="info-value">{{ $mouvement->date_operation ? $mouvement->date_operation->format('d/m/Y à H:i') : 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Statut :</td>
                            <td class="info-value">
                                @if($mouvement->statut === 'valide')
                                    <span class="badge badge-success">✅ Validé</span>
                                @elseif($mouvement->statut === 'en_attente')
                                    <span class="badge badge-warning">⏳ En attente</span>
                                @else
                                    <span class="badge" style="background: #f3f4f6; color: #6b7280;">{{ ucfirst($mouvement->statut) }}</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="col-50">
                    <table class="info-table">
                        <tr>
                            <td class="info-label">Type de mouvement :</td>
                            <td class="info-value">
                                @if($isEncaissement)
                                    <span class="badge badge-success">💰 Encaissement</span>
                                @else
                                    <span class="badge" style="background: #fee2e2; color: #991b1b;">💸 Décaissement</span>
                                @endif
                            </td>
                        </tr>
                        @if($mouvement->document)
                        <tr>
                            <td class="info-label">Document référencé :</td>
                            <td class="info-value" style="font-family: monospace; color: #7c3aed;">{{ $mouvement->document }}</td>
                        </tr>
                        @endif
                        @if($mouvement->created_at)
                        <tr>
                            <td class="info-label">Date d'enregistrement :</td>
                            <td class="info-value">{{ $mouvement->created_at->format('d/m/Y à H:i') }}</td>
                        </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- Informations de la caisse -->
    <div class="section">
        <div class="section-title">🏦 INFORMATIONS DE LA CAISSE</div>
        <table class="grid-table">
            <tr>
                <td class="col-50">
                    <table class="info-table">
                        <tr>
                            <td class="info-label">Caisse :</td>
                            <td class="info-value" style="color: #2563eb; font-weight: bold;">{{ $mouvement->caisse ? $mouvement->caisse->nom_caisse : 'N/A' }}</td>
                        </tr>
                        @if($mouvement->caisse && $mouvement->caisse->agence)
                        <tr>
                            <td class="info-label">Agence :</td>
                            <td class="info-value">{{ $mouvement->caisse->agence->libelle ?? 'N/A' }}</td>
                        </tr>
                        @endif
                    </table>
                </td>
                <td class="col-50">
                    <table class="info-table">
                        @if($mouvement->caissier)
                        <tr>
                            <td class="info-label">Caissier :</td>
                            <td class="info-value">{{ $mouvement->caissier->nom_complet ?? 'N/A' }}</td>
                        </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- Description et motif -->
    @if($mouvement->description || $mouvement->motif)
    <div class="section">
        <div class="section-title">📝 DÉTAILS</div>
        @if($mouvement->description)
        <div style="margin-bottom: 4px;">
            <div class="info-label" style="margin-bottom: 4px;">Description :</div>
            <div style="padding: 5px; background: #f9fafb; border-radius: 3px; font-size: 8px; color: #374151;">
                {{ $mouvement->description }}
            </div>
        </div>
        @endif
        @if($mouvement->motif)
        <div>
            <div class="info-label" style="margin-bottom: 4px;">Motif :</div>
            <div style="padding: 5px; background: #f9fafb; border-radius: 3px; font-size: 8px; color: #374151;">
                {{ $mouvement->motif }}
            </div>
        </div>
        @endif
    </div>
    @endif

    <!-- Zone de décharges -->
    <div class="decharge-section">
        
        <div class="decharge-box">
            
            <table class="signature-table">
                <tr>
                    <td class="signature-box">
                        <div class="decharge-signature-line">
                            <div class="decharge-signature-text">Cachet et signature</div>
                            <div class="decharge-signature-text" style="margin-top: 3px; font-weight: bold;">{{ $entreprise->nom ?? 'Entreprise' }}</div>
                            @if($mouvement->caissier)
                            <div class="decharge-signature-text" style="margin-top: 2px;">{{ $mouvement->caissier->nom_complet ?? 'N/A' }}</div>
                            @endif
                        </div>
                    </td>
                    <td class="signature-box">
                        <div class="decharge-signature-line">
                            <div class="decharge-signature-text">
                                @if($isEncaissement)
                                    Signature de la personne qui a effectué le versement
                                @else
                                    Signature de la personne qui a reçu l'argent
                                @endif
                            </div>
                            <div class="decharge-signature-text" style="margin-top: 3px; font-weight: bold;">
                                @if($isEncaissement)
                                    Préciser le nom:_________________________
                                @else
                                    Préciser le nom:_________________________
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])

</body>
</html>
