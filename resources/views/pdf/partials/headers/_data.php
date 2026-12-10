<?php

$entreprise = $entreprise ?? \App\Models\ParametreSociete::first();
$dateDoc = \Carbon\Carbon::now();

if (isset($document)) {
    foreach (['date_facture', 'date_avoir', 'date_bon_commande'] as $dateField) {
        if (isset($document->{$dateField})) {
            $dateDoc = is_string($document->{$dateField})
                ? \Carbon\Carbon::parse($document->{$dateField})
                : $document->{$dateField};
            break;
        }
    }
}

$codeDocument = isset($document) && isset($document->code_facture) ? $document->code_facture :
    (isset($document) && isset($document->code_avoir) ? $document->code_avoir :
    (isset($document) && isset($document->code_bon_commande) ? $document->code_bon_commande :
    (isset($document_code) ? $document_code : ($code_document ?? 'N/A'))));
$statutDocument = isset($document) && isset($document->statut) ? strtoupper($document->statut) : null;
$telephones = $entreprise ? implode(' / ', array_filter([$entreprise->tel_1, $entreprise->tel_2])) : '';
$logoPath = $entreprise && method_exists($entreprise, 'resolveLogoFilePath')
    ? $entreprise->resolveLogoFilePath()
    : null;

if (! $logoPath) {
    foreach ([
        public_path('images/logo/logo-entreprise.jpg'),
        public_path('images/logo/logo-entreprise.png'),
        public_path('storage/logo/logo_entreprise.png'),
        public_path('images/logo/logo.png'),
    ] as $candidate) {
        if (file_exists($candidate)) {
            $logoPath = $candidate;
            break;
        }
    }
}

$hasLegalInformation = $entreprise && ($entreprise->siret || $entreprise->num_contribuable || $entreprise->centre_rattachement);
$hasContactInformation = $entreprise && ($entreprise->adresse || $entreprise->bp || $telephones || $entreprise->fax || $entreprise->email || $entreprise->site_web);
