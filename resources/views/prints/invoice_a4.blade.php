@php
    $format = $format ?? null;
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    $modeleHeader = $format && $format->header_template ? $format->header_template : ($entreprise->modele_header ?? 'classique');
    $modeleFooter = $format && $format->footer_template ? $format->footer_template : ($entreprise->modele_footer ?? 'simple');
    $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
    $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];
    if (!in_array($modeleHeader, $headersDisponibles)) { $modeleHeader = 'classique'; }
    if (!in_array($modeleFooter, $footersDisponibles)) { $modeleFooter = 'simple'; }
    $paperW = $format ? (int) $format->paper_width_mm : 210;
    $paperH = $format && $format->paper_height_mm ? (int) $format->paper_height_mm : 297;
    $fontSize = $format ? (int) $format->font_size : 10;
    $marginTop = $format ? (int) $format->margin_top : 10;
    $marginRight = $format ? (int) $format->margin_right : 8;
    $marginBottom = $format ? (int) $format->margin_bottom : 10;
    $marginLeft = $format ? (int) $format->margin_left : 8;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture - {{ $facture->code_facture }}</title>
    @include('pdf.partials.styles')
    <style>
        @page {
            size: {{ $paperW }}mm {{ $paperH }}mm;
            margin: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm;
        }
        body {
            width: {{ $paperW }}mm;
            font-size: {{ $fontSize }}px;
        }
    </style>
</head>
<body>
    @include("pdf.partials.headers.{$modeleHeader}", [
        'document_title' => 'FACTURE',
        'document_code' => $code_document ?? $facture->code_facture,
        'document' => $facture,
        'entreprise' => $entreprise
    ])

    @include('pdf.partials.facture.commentaires', ['facture' => $facture])


    <div class="info-columns">
        @include('pdf.partials.facture.client-info', ['facture' => $facture])
        @include('pdf.partials.facture.facture-info', ['facture' => $facture])
    </div>

    @include('pdf.partials.facture.articles-table', ['facture' => $facture])

    @include('pdf.partials.facture.totals-summary', ['facture' => $facture])

    @include("pdf.partials.footers.{$modeleFooter}", ['entreprise' => $entreprise])
</body>
</html>
