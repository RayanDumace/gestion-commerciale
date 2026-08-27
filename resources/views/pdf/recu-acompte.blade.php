<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu d'Acompte - {{ $facture->code_facture ?? 'N/A' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1f2937; line-height: 1.2; padding: 10px; }
        .header-title { text-align: center; margin: 15px 0; padding: 15px; background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 1px solid #10b981; border-radius: 3px; }
        .header-title h1 { font-size: 20px; color: #065f46; margin-bottom:  3px; }
        .header-title .date { font-size: 8px; color: #6b7280; }
        .section { margin-bottom: 12px; padding: 5px; border: 1px solid #e5e7eb; border-radius: 3px; background: #f9fafb; }
        .section-title { font-size: 8px; font-weight: bold; color: #10b981; margin-bottom: 4px; padding-bottom: 5px; border-bottom: 2px solid #10b981; }
        .info-row { display: table; width: 100%; margin: 4px 0; }
        .info-label { display: table-cell; font-size: 8px; font-weight: bold; color: #6b7280; width: 40%; }
        .info-value { display: table-cell; font-size: 8px; color: #1f2937; font-weight: bold; }
        .grid-2 { display: table; width: 100%; }
        .col-50 { display: table-cell; width: 50%; padding: 0 5px; }
        .montant-box { padding: 12px; margin: 8px 0; border-radius: 6px; text-align: center; border: 1px solid; }
        .montant-box.principal { background: #d1fae5; border-color: #10b981; }
        .montant-label { font-size: 8px; color: #6b7280; margin-bottom:  3px; }
        .montant-value { font-size: 20px; font-weight: bold; color: #065f46; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 3px; font-size: 8px; font-weight: bold; }
        .badge-success { background: #d1fae5; color: #065f46; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 7px; color: #6b7280; padding: 5px; border-top: 1px solid #e5e7eb; }
        @page { margin: 10mm 25mm 20mm 25mm; }
        .highlight-box { background: #fef3c7; border: 1px solid #f59e0b; border-radius: 6px; padding: 5px; margin: 10px 0; }
        .signature-area { margin-top: 30px; padding-top: 15px; border-top: 1px solid #e5e7eb; }
        .signature-box { display: table-cell; width: 50%; padding: 0 10px; }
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

    @include("pdf.partials.headers.{$modeleHeader}", ['entreprise' => $entreprise, 'document_title' => 'REÇU D\'ACOMPTE', 'document_code' => 'Acompte - ' . ($facture->code_facture ?? 'N/A')])

    <div class="header-title">
        <h1>✅ REÇU D'ACOMPTE</h1>
        <div class="date">Généré le {{ $date_generation->format('d/m/Y à H:i:s') }}</div>
    </div>

    <div class="section">
        <div class="montant-box principal">
            <div class="montant-label">MONTANT DE L'ACOMPTE</div>
            <div class="montant-value">{{ number_format($montant_acompte, 0, ',', ' ') }} FCFA</div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">💳 INFORMATIONS</div>
        <div class="grid-2">
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Référence :</div>
                    <div class="info-value" style="font-family: monospace;">Acompte initial - {{ $facture->code_facture ?? 'N/A' }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date :</div>
                    <div class="info-value">{{ $date_acompte ? \Carbon\Carbon::parse($date_acompte)->format('d/m/Y') : 'N/A' }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Mode de paiement :</div>
                    <div class="info-value"><span class="badge badge-success">{{ $facture->mode_paiement ?? 'N/A' }}</span></div>
                </div>
            </div>
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Type :</div>
                    <div class="info-value"><span class="badge badge-success">Acompte initial</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">📄 INFORMATIONS DE LA FACTURE / CRÉANCE</div>
        <div class="grid-2">
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">N° Facture :</div>
                    <div class="info-value" style="color: #2563eb;">{{ $facture->code_facture ?? 'N/A' }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Client :</div>
                    <div class="info-value">{{ $facture->client ? $facture->client->nom : ($facture->acheteur ?? 'N/A') }}</div>
                </div>
                @if($facture->client)
                <div class="info-row">
                    <div class="info-label">Code client :</div>
                    <div class="info-value">{{ $facture->client->code }}</div>
                </div>
                @endif
            </div>
            <div class="col-50">
                <div class="info-row">
                    <div class="info-label">Date facture :</div>
                    <div class="info-value">{{ $facture->date_facture ? \Carbon\Carbon::parse($facture->date_facture)->format('d/m/Y') : 'N/A' }}</div>
                </div>
                @if($facture->date_echeance)
                <div class="info-row">
                    <div class="info-label">Date échéance :</div>
                    <div class="info-value">{{ \Carbon\Carbon::parse($facture->date_echeance)->format('d/m/Y') }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">💰 SITUATION</div>
        <div class="grid-2">
            <div class="col-50">
                <div class="highlight-box">
                    <div class="info-row">
                        <div class="info-label">Montant total (créance) :</div>
                        <div class="info-value">{{ number_format($montant_initial, 0, ',', ' ') }} FCFA</div>
                    </div>
                </div>
            </div>
            <div class="col-50">
                <div class="highlight-box" style="background: #d1fae5; border-color: #10b981;">
                    <div class="info-row">
                        <div class="info-label">Reste à payer après acompte :</div>
                        <div class="info-value" style="color: #065f46;">{{ number_format($reste_apres, 0, ',', ' ') }} FCFA</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="signature-area">
        <div class="grid-2">
            <div class="signature-box">
                <div style="text-align: center; margin-top: 40px;">
                    <div style="border-top: 1px solid #1f2937; width: 150px; margin: 0 auto; padding-top: 5px;">
                        <div style="font-size: 8px; color: #6b7280;">Cachet et signature</div>
                        <div style="font-size: 8px; color: #6b7280; margin-top: 2px;">{{ $entreprise->nom ?? 'Entreprise' }}</div>
                    </div>
                </div>
            </div>
            <div class="signature-box">
                <div style="text-align: center; margin-top: 40px;">
                    <div style="border-top: 1px solid #1f2937; width: 150px; margin: 0 auto; padding-top: 5px;">
                        <div style="font-size: 8px; color: #6b7280;">Signature du client</div>
                        <div style="font-size: 8px; color: #6b7280; margin-top: 2px;">{{ $facture->client ? $facture->client->nom : ($facture->acheteur ?? 'N/A') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])

</body>
</html>
