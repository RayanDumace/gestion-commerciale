<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuration des exports PDF
    |--------------------------------------------------------------------------
    |
    | Ce fichier permet de personnaliser l'apparence des documents PDF exportés
    |
    */

    'entreprise' => [
        'nom' => env('APP_NAME', 'ExSafe ERP'),
        'slogan' => env('ENTREPRISE_SLOGAN', 'Système de Gestion Intégré'),
        'adresse' => env('ENTREPRISE_ADRESSE', 'Votre adresse ici'),
        'telephone' => env('ENTREPRISE_TELEPHONE', '+237 XXX XXX XXX'),
        'email' => env('ENTREPRISE_EMAIL', 'contact@exsafe.com'),
        'site_web' => env('ENTREPRISE_SITE_WEB', 'www.exsafe.com'),
        'logo' => env('ENTREPRISE_LOGO', 'images/logo/logo-entreprise.jpg'), // Chemin vers le logo dans public/
    ],

    'couleurs' => [
        'primaire' => '#2563eb',      // Bleu principal
        'secondaire' => '#1e40af',    // Bleu foncé
        'accent' => '#60a5fa',        // Bleu clair
        'texte' => '#1f2937',         // Gris foncé
        'texte_leger' => '#6b7280',   // Gris moyen
        'bordure' => '#e5e7eb',       // Gris clair
    ],

    'styles' => [
        'titre_taille' => '24px',
        'sous_titre_taille' => '16px',
        'texte_taille' => '12px',
        'police' => 'DejaVu Sans',
    ],

    'options' => [
        'afficher_logo' => true, // Activé pour afficher le logo
        'afficher_date_export' => true,
        'afficher_statistiques' => true,
        'format_date' => 'd/m/Y H:i',
        'orientation' => 'landscape', // portrait ou landscape
        'taille_papier' => 'a4',
    ],
];

