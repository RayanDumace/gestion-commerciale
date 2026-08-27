<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aperçu - Modèle {{ $modele_header }} / {{ $modele_footer }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    <style>
        body {
            color: #1e293b !important;
            background: #ffffff !important;
        }
        
        /* Forcer les couleurs pour DomPDF avec classes */
        .header-elegant-bg,
        .header-elegant-bg * {
            color: #ffffff !important;
        }
        
        /* Forcer les couleurs pour DomPDF */
        div[style*="background: linear-gradient(135deg, #1e3a8a"],
        div[style*="background:linear-gradient(135deg, #1e3a8a"],
        div[style*="background: linear-gradient(135deg, #6366f1"],
        div[style*="background:linear-gradient(135deg, #6366f1"] {
            color: #ffffff !important;
        }
        
        div[style*="background: linear-gradient(135deg, #1e3a8a"] *,
        div[style*="background:linear-gradient(135deg, #1e3a8a"] *,
        div[style*="background: linear-gradient(135deg, #6366f1"] *,
        div[style*="background:linear-gradient(135deg, #6366f1"] * {
            color: #ffffff !important;
        }
        
        div[style*="background: #1e293b"],
        div[style*="background:#1e293b"] {
            color: #ffffff !important;
        }
        
        div[style*="background: #1e293b"] *,
        div[style*="background:#1e293b"] * {
            color: #ffffff !important;
        }
    </style>
@php
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (!in_array($modele_header, $headersDisponibles)) {
        $modeleHeader = 'classique';
    } else {
        $modeleHeader = $modele_header;
    }
    if (!in_array($modele_footer, $footersDisponibles)) {
        $modeleFooter = 'simple';
    } else {
        $modeleFooter = $modele_footer;
    }
@endphp

@include("pdf.partials.headers.{$modeleHeader}", [
    'document_title' => $document_title ?? 'APERÇU FACTURE',
    'document_code' => $document_code ?? 'FAC-2024-001',
    'document' => $document,
    'entreprise' => $entreprise
])

<div style="padding: 20px;">
    <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 30px; text-align: center; margin: 20px 0;">
        <h2 style="color: #1e293b; font-size: 14px; margin-bottom:  3px;">Aperçu du modèle</h2>
        <p style="color: #64748b; font-size: 8px; margin-bottom: 6px;">
            Ceci est un aperçu du modèle d'en-tête "<strong>{{ ucfirst($modeleHeader) }}</strong>" 
            et du modèle de pied de page "<strong>{{ ucfirst(str_replace('-', ' ', $modeleFooter)) }}</strong>"
        </p>
        <div style="background: white; border: 1px solid #e5e7eb; border-radius: 3px; padding: 15px; margin-top: 20px;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f1f5f9;">
                        <th style="padding: 5px; text-align: left; border: 1px solid #e5e7eb;">Article</th>
                        <th style="padding: 5px; text-align: center; border: 1px solid #e5e7eb;">Qté</th>
                        <th style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">Prix HT</th>
                        <th style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">Total TTC</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding: 5px; border: 1px solid #e5e7eb;">Article exemple 1</td>
                        <td style="padding: 5px; text-align: center; border: 1px solid #e5e7eb;">2</td>
                        <td style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">10 000 FCFA</td>
                        <td style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">23 850 FCFA</td>
                    </tr>
                    <tr>
                        <td style="padding: 5px; border: 1px solid #e5e7eb;">Article exemple 2</td>
                        <td style="padding: 5px; text-align: center; border: 1px solid #e5e7eb;">1</td>
                        <td style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">15 000 FCFA</td>
                        <td style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">17 875 FCFA</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr style="background: #f8fafc; font-weight: bold;">
                        <td colspan="3" style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">Total TTC</td>
                        <td style="padding: 5px; text-align: right; border: 1px solid #e5e7eb;">41 725 FCFA</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

