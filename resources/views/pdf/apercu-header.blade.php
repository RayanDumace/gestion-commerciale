<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aperçu - Header {{ $modele_header }}</title>
    @include('pdf.partials.styles')
    <style>
        /* Forcer les couleurs pour DomPDF */
        body {
            color: #1e293b !important;
            background: #ffffff !important;
        }
        
        /* Tous les éléments dans un div avec fond bleu doivent être blancs */
        .header-elegant-bg,
        .header-elegant-bg * {
            color: #ffffff !important;
        }
        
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
        
        /* Forcer le texte blanc dans les sections avec fond sombre */
        div[style*="background: #1e293b"],
        div[style*="background:#1e293b"] {
            color: #ffffff !important;
        }
        
        div[style*="background: #1e293b"] *,
        div[style*="background:#1e293b"] * {
            color: #ffffff !important;
        }
    </style>
</head>
<body>
@php
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    if (!in_array($modele_header, $headersDisponibles)) {
        $modeleHeader = 'classique';
    } else {
        $modeleHeader = $modele_header;
    }
@endphp

@include("pdf.partials.headers.{$modeleHeader}", [
    'document_title' => $document_title ?? 'APERÇU FACTURE',
    'document_code' => $document_code ?? 'FAC-2024-001',
    'document' => $document,
    'entreprise' => $entreprise
])

<div style="padding: 20px; text-align: center; color: #94a3b8; font-size: 8px; margin-top: 20px;">
    <p>Ceci est un aperçu du modèle d'en-tête "<strong>{{ ucfirst($modeleHeader) }}</strong>"</p>
</div>

@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleFooter = $entreprise->modele_footer ?? 'simple';
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (!in_array($modeleFooter, $footersDisponibles)) {
        $modeleFooter = 'simple';
    }
@endphp

@include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>

