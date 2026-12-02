<?php

/**
 * Effets des mutations (write set) pour la synchronisation des fenêtres.
 *
 * Chaque entrée décrit les tags réellement modifiés par une action. Le front
 * ne rafraîchit une fenêtre que si l'un de ses tags de lecture est touché.
 *
 * Priorité de résolution :
 *   1. actions[Controller@method]  (effet précis)
 *   2. controllers[Controller]     (effet par défaut du contrôleur)
 *   3. paths[].pattern             (fallback pour les closures / routes non mappées)
 *   4. DataChanges::touch()        (complément contextuel déclaré par le contrôleur)
 */
return [
    'header' => 'X-Data-Changed',

    'controllers' => [
        'App\Http\Controllers\ActivityLogController' => [],
        'App\Http\Controllers\AgenceController' => ['agences'],
        'App\Http\Controllers\ArticleController' => ['articles'],
        'App\Http\Controllers\AvoirController' => ['avoirs', 'clients', 'creances', 'factures', 'comptabilite'],
        'App\Http\Controllers\AutresUtilisateursController' => ['utilisateurs'],
        'App\Http\Controllers\BanqueController' => ['banques'],
        'App\Http\Controllers\BillingFormatController' => ['parametres-facturation'],
        'App\Http\Controllers\BonCommandeController' => ['bons-commandes', 'clients'],
        'App\Http\Controllers\BordereauLivraisonController' => ['bordereaux', 'livraisons'],
        'App\Http\Controllers\CaisseController' => ['caisses'],
        'App\Http\Controllers\CaissierController' => ['caissiers', 'utilisateurs'],
        'App\Http\Controllers\CategorieArticleController' => ['categories-articles', 'articles'],
        'App\Http\Controllers\CategorieMPController' => ['production'],
        'App\Http\Controllers\CategorieMarchandiseController' => ['production'],
        'App\Http\Controllers\ClientController' => ['clients'],
        'App\Http\Controllers\CommerciauxController' => ['commerciaux'],
        'App\Http\Controllers\ComptabilisationController' => ['comptabilite', 'parametres'],
        'App\Http\Controllers\CompteBancaireController' => ['banques'],
        'App\Http\Controllers\CompteComptableTresorerieController' => ['comptabilite', 'banques'],
        'App\Http\Controllers\CompteStandardController' => ['comptabilite'],
        'App\Http\Controllers\ConditionnementController' => ['conditionnements', 'articles'],
        'App\Http\Controllers\CreerProformasRecouvrementController' => ['proformas', 'creances', 'clients'],
        'App\Http\Controllers\DatabaseSettingsController' => ['parametres'],
        'App\Http\Controllers\DocumentDuplicationController' => [],
        'App\Http\Controllers\EcritureComptableController' => ['comptabilite'],
        'App\Http\Controllers\EcritureComptableProductionController' => ['comptabilite', 'production'],
        'App\Http\Controllers\EntreeStockController' => ['entrees-stock', 'stock', 'articles'],
        'App\Http\Controllers\ExportController' => [],
        'App\Http\Controllers\FactureController' => ['factures', 'creances', 'clients', 'stock', 'comptabilite'],
        'App\Http\Controllers\FactureVenteDirectController' => ['factures', 'creances', 'clients', 'stock', 'comptabilite'],
        'App\Http\Controllers\ImportController' => ['import', 'factures', 'proformas', 'avoirs', 'bons-commandes', 'livraisons', 'bordereaux', 'stock', 'articles', 'clients', 'creances', 'reglements', 'production', 'comptabilite'],
        'App\Http\Controllers\ImportMappingController' => ['import'],
        'App\Http\Controllers\InventaireController' => ['inventaires', 'stock'],
        'App\Http\Controllers\LivraisonController' => ['livraisons', 'bordereaux', 'stock'],
        'App\Http\Controllers\MagasinierController' => ['magasiniers', 'utilisateurs'],
        'App\Http\Controllers\MarchandiseController' => ['production', 'articles'],
        'App\Http\Controllers\MarchandiseProduiteController' => ['production'],
        'App\Http\Controllers\MatierePremiereController' => ['production', 'articles'],
        'App\Http\Controllers\ModePaiementController' => ['modes-paiement'],
        'App\Http\Controllers\MotifRemiseController' => ['remises'],
        'App\Http\Controllers\MouvementCaisseController' => ['mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\OnlineUserController' => [],
        'App\Http\Controllers\OperationBancaireController' => ['operations-bancaires', 'banques', 'tresorerie'],
        'App\Http\Controllers\OrdreProductionController' => ['production', 'stock'],
        'App\Http\Controllers\OrdreProductionMarchandiseController' => ['production', 'stock'],
        'App\Http\Controllers\OrdreProductionMPController' => ['production', 'stock'],
        'App\Http\Controllers\ParametreComptableGesComController' => ['parametres-comptables', 'comptabilite'],
        'App\Http\Controllers\ParametreComptableGesproController' => ['parametres-comptables', 'comptabilite', 'production'],
        'App\Http\Controllers\ParametreComptableMPController' => ['parametres-comptables', 'production'],
        'App\Http\Controllers\ParametreFacturationController' => ['parametres-facturation'],
        'App\Http\Controllers\ParametreSocieteController' => ['entreprise', 'parametres'],
        'App\Http\Controllers\ProductionController' => ['production', 'stock'],
        'App\Http\Controllers\ProformaController' => ['proformas', 'clients'],
        'App\Http\Controllers\PublicDatabaseConfigController' => [],
        'App\Http\Controllers\ReglementController' => ['reglements', 'creances', 'factures', 'encaissements', 'caisses', 'tresorerie'],
        'App\Http\Controllers\RemiseController' => ['remises'],
        'App\Http\Controllers\SecurityController' => ['utilisateurs'],
        'App\Http\Controllers\SerieLotController' => ['production'],
        'App\Http\Controllers\SortieStockController' => ['sorties-stock', 'stock', 'articles'],
        'App\Http\Controllers\SortieStockMPController' => ['stock', 'production'],
        'App\Http\Controllers\StockParEntrepotController' => ['stock'],
        'App\Http\Controllers\SuiviCreancesController' => ['creances', 'factures', 'clients'],
        'App\Http\Controllers\SuiviLivraisonController' => ['livraisons'],
        'App\Http\Controllers\SuperUtilisateurController' => ['utilisateurs'],
        'App\Http\Controllers\TauxPrecompteController' => ['precomptes'],
        'App\Http\Controllers\TauxRemiseController' => ['remises'],
        'App\Http\Controllers\TauxTvaController' => ['tva'],
        'App\Http\Controllers\TransporteurController' => ['transporteurs'],
        'App\Http\Controllers\TypeAvoirController' => ['types-avoir'],
        'App\Http\Controllers\TypeElementCompteController' => ['comptabilite', 'parametres'],
        'App\Http\Controllers\UserPasswordController' => ['utilisateurs'],
        'App\Http\Controllers\UtilisateurController' => ['utilisateurs'],
        'App\Http\Controllers\VendeurController' => ['vendeurs'],
        'App\Http\Controllers\VilleController' => ['villes'],
    ],

    'actions' => [
        // --- Factures (nouveau système) ---
        'App\Http\Controllers\FactureController@enregistrerPaiement' => ['factures', 'creances', 'clients', 'reglements', 'encaissements', 'caisses', 'mouvements-caisse', 'tresorerie'],
        'App\Http\Controllers\FactureController@updateCommentaireImpression' => ['factures'],

        // --- Factures de vente directe ---
        'App\Http\Controllers\FactureVenteDirectController@paiement' => ['factures', 'creances', 'clients', 'reglements', 'encaissements', 'caisses', 'mouvements-caisse', 'tresorerie'],
        'App\Http\Controllers\FactureVenteDirectController@envoyerRappel' => ['factures', 'creances'],
        'App\Http\Controllers\FactureVenteDirectController@envoyerRelance' => ['factures', 'creances'],
        'App\Http\Controllers\FactureVenteDirectController@miseEnRecouvrement' => ['factures', 'creances'],
        'App\Http\Controllers\FactureVenteDirectController@modifierEcheance' => ['factures', 'creances'],
        'App\Http\Controllers\FactureVenteDirectController@updateCommentaireImpression' => ['factures'],

        // --- Proformas ---
        'App\Http\Controllers\ProformaController@convertirEnFacture' => ['proformas', 'factures', 'clients', 'stock', 'creances', 'comptabilite'],
        'App\Http\Controllers\ProformaController@confirmer' => ['proformas'],
        'App\Http\Controllers\ProformaController@valider' => ['proformas'],
        'App\Http\Controllers\ProformaController@annuler' => ['proformas'],

        // --- Avoirs ---
        'App\Http\Controllers\AvoirController@updateCommentaireImpression' => ['avoirs'],

        // --- Bons de commande ---
        'App\Http\Controllers\BonCommandeController@updateCommentaireImpression' => ['bons-commandes'],

        // --- Bordereaux / livraisons ---
        'App\Http\Controllers\BordereauLivraisonController@convertirEnFacture' => ['bordereaux', 'factures', 'livraisons', 'clients', 'stock', 'creances', 'comptabilite'],
        'App\Http\Controllers\BordereauLivraisonController@store' => ['bordereaux', 'livraisons'],
        'App\Http\Controllers\BordereauLivraisonController@valider' => ['bordereaux', 'livraisons', 'stock'],
        'App\Http\Controllers\BordereauLivraisonController@annuler' => ['bordereaux', 'livraisons', 'stock'],
        'App\Http\Controllers\BordereauLivraisonController@marquerLivre' => ['bordereaux', 'livraisons'],
        'App\Http\Controllers\BordereauLivraisonController@updateCommentaireImpression' => ['bordereaux'],
        'App\Http\Controllers\LivraisonController@updateCommentaireImpression' => ['livraisons'],

        // --- Trésorerie ---
        'App\Http\Controllers\MouvementCaisseController@store' => ['mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@update' => ['mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@valider' => ['mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@storeAvance' => ['avances', 'mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@storeEncaissement' => ['encaissements', 'mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@storeDecaissement' => ['decaissements', 'mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@storeTransfert' => ['mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@ouvrirCloture' => ['cloture-journaliere', 'mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@fermerCloture' => ['cloture-journaliere', 'mouvements-caisse', 'caisses', 'tresorerie'],
        'App\Http\Controllers\MouvementCaisseController@validerCloture' => ['cloture-journaliere', 'mouvements-caisse', 'caisses', 'tresorerie'],

        // --- Créances / règlements ---
        'App\Http\Controllers\SuiviCreancesController@store' => ['creances', 'factures', 'clients'],
        'App\Http\Controllers\SuiviCreancesController@enregistrerPaiement' => ['creances', 'factures', 'clients', 'reglements', 'encaissements', 'caisses', 'mouvements-caisse', 'tresorerie'],
        'App\Http\Controllers\SuiviCreancesController@creerAlerte' => ['creances'],
        'App\Http\Controllers\SuiviCreancesController@marquerAlerte' => ['creances'],

        // --- Référentiels sans impact métier (génération de codes / exports) ---
        'App\Http\Controllers\ArticleController@genererCodeArticle' => [],
        'App\Http\Controllers\ArticleController@genererCompte' => [],
        'App\Http\Controllers\CategorieArticleController@genererCodeCategorie' => [],
        'App\Http\Controllers\CategorieArticleController@genererProchainCompte' => [],
        'App\Http\Controllers\ComptabilisationController@genererCodeCommercial' => [],
        'App\Http\Controllers\ComptabilisationController@genererCodeVendeur' => [],
        'App\Http\Controllers\ComptabilisationController@genererCompteClient' => [],
        'App\Http\Controllers\InventaireController@exporter' => [],
        'App\Http\Controllers\StockParEntrepotController@envoyerAlertesEmail' => [],

        // --- Import ---
        'App\Http\Controllers\ImportController@generateIdMapping' => ['import'],
    ],

    /*
     | Fallback par chemin (closures, routes sans contrôleur mappé).
     | Les règles sont évaluées dans l'ordre.
     */
    'paths' => [
        ['pattern' => '#^(?:api/)?(?:new-)?factures(?:/|$)#', 'tags' => ['factures']],
        ['pattern' => '#^(?:api/)?(?:new-)?proformas?(?:/|$)#', 'tags' => ['proformas']],
        ['pattern' => '#^avoirs(?:/|$)#', 'tags' => ['avoirs']],
        ['pattern' => '#^api/bons-commande(?:/|$)#', 'tags' => ['bons-commandes']],
        ['pattern' => '#^bordereaux-livraison(?:/|$)#', 'tags' => ['bordereaux', 'livraisons']],
        ['pattern' => '#^conversions-bordereau-facture(?:/|$)#', 'tags' => ['bordereaux', 'factures', 'livraisons']],
        ['pattern' => '#^livraisons(?:/|$)#', 'tags' => ['livraisons']],
        ['pattern' => '#^suivi-livraisons(?:/|$)#', 'tags' => ['livraisons']],
        ['pattern' => '#^entrees-stock(?:/|$)#', 'tags' => ['entrees-stock', 'stock']],
        ['pattern' => '#^sorties-stock(?:/|$)#', 'tags' => ['sorties-stock', 'stock']],
        ['pattern' => '#^inventaire(?:/|$)#', 'tags' => ['inventaires', 'stock']],
        ['pattern' => '#^api/stocks-par-entrepot(?:/|$)#', 'tags' => ['stock']],
        ['pattern' => '#^clients(?:/|$)#', 'tags' => ['clients']],
        ['pattern' => '#^articles(?:/|$)#', 'tags' => ['articles']],
        ['pattern' => '#^categories(?:/|$)#', 'tags' => ['categories-articles', 'articles']],
        ['pattern' => '#^api/(?:ordres-production|productions|ecritures-comptables-production)#', 'tags' => ['production']],
        ['pattern' => '#^api/projets(?:/|$)#', 'tags' => ['projets', 'stock']],
        ['pattern' => '#^api/sync/sync-all#', 'tags' => ['import', 'factures', 'proformas', 'avoirs', 'bons-commandes', 'livraisons', 'bordereaux', 'stock', 'articles', 'clients', 'creances', 'reglements', 'production', 'comptabilite']],
    ],

    /*
     | Identifiants de route → tag fin (type:id).
     | Un tag fin n'est ajouté que si son type est déjà touché par la mutation.
     */
    'id_parameters' => [
        'facture' => 'factures',
        'proforma' => 'proformas',
        'bonCommande' => 'bons-commandes',
        'bordereau' => 'bordereaux',
        'livraison' => 'livraisons',
        'client' => 'clients',
        'clientId' => 'clients',
        'article' => 'articles',
        'entree_stock' => 'entrees-stock',
        'sortie_stock' => 'sorties-stock',
        'mouvement' => 'mouvements-caisse',
        'caisse' => 'caisses',
        'banque' => 'banques',
        'agence' => 'agences',
        'ville' => 'villes',
        'commercial' => 'commerciaux',
        'vendeur' => 'vendeurs',
        'caissier' => 'caissiers',
        'magasinier' => 'magasiniers',
        'reglement' => 'reglements',
        'operationBancaire' => 'operations-bancaires',
        'compteBancaire' => 'banques',
        'typeAvoir' => 'types-avoir',
        'tauxRemise' => 'remises',
        'tauxPrecompte' => 'precomptes',
        'taux' => 'tva',
        'remise' => 'remises',
        'motifRemise' => 'remises',
        'conditionnement' => 'conditionnements',
        'transporteur' => 'transporteurs',
        'ordreProduction' => 'production',
        'parametreComptableMP' => 'parametres-comptables',
        'ecriture' => 'comptabilite',
    ],

    'id_patterns' => [
        '#^avoirs/(\d+)#' => 'avoirs',
        '#^echeances/(\d+)#' => 'factures',
        '#^clients/(\d+)#' => 'clients',
        '#^(?:api/)?caisses/(\d+)#' => 'caisses',
        '#^(?:api/)?(?:new-)?factures/(\d+)#' => 'factures',
        '#^vente-articles/(\d+)#' => 'factures',
        '#^(?:api/)?(?:new-)?proformas?/(\d+)#' => 'proformas',
        '#^bordereaux-livraison/(\d+)#' => 'bordereaux',
        '#^livraisons/(\d+)#' => 'livraisons',
        '#^entrees-stock/(\d+)#' => 'entrees-stock',
        '#^sorties-stock/(\d+)#' => 'sorties-stock',
        '#^reglements/(\d+)#' => 'reglements',
        '#^utilisateurs/(\d+)#' => 'utilisateurs',
    ],
];
