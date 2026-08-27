@php
    $entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
    
    // Déterminer le type de modèle à utiliser
    $modeleFactureType = $entreprise->modele_facture_type ?? 'modulaire';
    $modeleFactureComplet = $entreprise->modele_facture_complet ?? null;
    
    // Si mode complet et modèle spécifié, utiliser le modèle complet
    if ($modeleFactureType === 'complet' && $modeleFactureComplet) {
        // Vérifier que le modèle complet existe
        $modeleCompletPath = "pdf.factures-completes.{$modeleFactureComplet}";
        if (view()->exists($modeleCompletPath)) {
            // Inclure le modèle complet
            @endphp
            @include($modeleCompletPath, [
                'facture' => $facture,
                'document' => $facture,
                'entreprise' => $entreprise,
                'code_document' => $code_document ?? $facture->code_facture
            ])
            @php
            return;
        }
    }
    
    // Sinon, utiliser le système modulaire (par défaut)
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
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture - {{ $facture->code_facture }}</title>
    @include('pdf.partials.styles')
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
