<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aperçu - Footer {{ $modele_footer }}</title>
    @include('pdf.partials.styles')
</head>
<body>
<style>
    body {
        color: #1e293b !important;
        background: #ffffff !important;
    }
    
    /* Forcer les couleurs pour DomPDF */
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
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (!in_array($modele_footer, $footersDisponibles)) {
        $modeleFooter = 'simple';
    } else {
        $modeleFooter = $modele_footer;
    }
@endphp

<div style="padding: 20px; min-height: 80vh; display: flex; flex-direction: column; justify-content: flex-end;">
    <div style="text-align: center; color: #94a3b8; font-size: 8px; margin-bottom: 20px;">
        <p>Ceci est un aperçu du modèle de pied de page "<strong>{{ ucfirst(str_replace('-', ' ', $modeleFooter)) }}</strong>"</p>
    </div>
    
    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</div>
</body>
</html>

