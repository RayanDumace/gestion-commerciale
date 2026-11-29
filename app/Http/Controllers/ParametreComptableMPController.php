<?php

namespace App\Http\Controllers;

use App\Models\ParametreComptableMP;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ParametreComptableMPController extends Controller
{
    /**
     * Afficher les paramètres comptables
     */
    public function index(): JsonResponse
    {
        $parametres = ParametreComptableMP::getParametres();

        return response()->json($parametres);
    }

    /**
     * Sauvegarder les paramètres comptables
     */
    public function store(Request $request): JsonResponse
    {
        $regles = ParametreComptableMP::getReglesValidation();
        $data = $request->validate($regles);

        // Ajouter les informations d'audit
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();

        try {
            DB::beginTransaction();

            // Vérifier s'il existe déjà des paramètres
            $parametres = ParametreComptableMP::first();

            if ($parametres) {
                // Mettre à jour les paramètres existants
                $parametres->update($data);
            } else {
                // Créer de nouveaux paramètres
                $parametres = ParametreComptableMP::create($data);
            }

            DB::commit();

            return response()->json([
                'message' => 'Paramètres sauvegardés avec succès',
                'data' => $parametres,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la sauvegarde des paramètres',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mettre à jour les paramètres comptables
     */
    public function update(Request $request, ParametreComptableMP $parametreComptableMP): JsonResponse
    {
        $regles = ParametreComptableMP::getReglesValidation();
        $data = $request->validate($regles);

        // Ajouter les informations d'audit
        $data['updated_by'] = Auth::id();

        try {
            DB::beginTransaction();

            $parametreComptableMP->update($data);

            DB::commit();

            return response()->json([
                'message' => 'Paramètres mis à jour avec succès',
                'data' => $parametreComptableMP,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la mise à jour des paramètres',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Vérifier l'existence d'un compte dans le plan comptable
     */
    public function verifierCompte($compte): JsonResponse
    {
        if (empty($compte)) {
            return response()->json([
                'existe' => false,
                'message' => 'Compte non spécifié',
            ]);
        }

        // Chercher dans la table comptes_standards
        $compteExiste = DB::table('comptes_standards')
            ->where('numero', $compte)
            ->where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', 2)) // Utiliser le plan comptable actif
            ->exists();

        if ($compteExiste) {
            $compteInfo = DB::table('comptes_standards')
                ->where('numero', $compte)
                ->where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', 2))
                ->first();

            return response()->json([
                'existe' => true,
                'message' => 'Compte trouvé dans le plan comptable',
                'compte' => $compteInfo,
            ]);
        } else {
            return response()->json([
                'existe' => false,
                'message' => 'Compte non trouvé dans le plan comptable',
            ]);
        }
    }

    /**
     * Obtenir les statistiques des paramètres
     */
    public function getStatistiques(): JsonResponse
    {
        $parametres = ParametreComptableMP::getParametres();

        $stats = [
            'total_comptes' => 20, // Nombre total de comptes configurables
            'comptes_configures' => 0,
            'comptes_obligatoires' => 3,
            'comptes_obligatoires_configures' => 0,
            'comptes_optionnels' => 17,
            'comptes_optionnels_configures' => 0,
            'methode_valorisation' => $parametres->methode_valorisation ?? 'cmup',
            'taux_tva_defaut' => $parametres->taux_tva_defaut ?? 18,
            'devise_principale' => $parametres->devise_principale ?? 'XAF',
            'est_complet' => $parametres->estComplet(),
        ];

        // Compter les comptes configurés
        $comptesConfigures = 0;
        $comptesObligatoiresConfigures = 0;
        $comptesOptionnelsConfigures = 0;

        // Comptes obligatoires
        $comptesObligatoires = $parametres->getComptesObligatoires();
        foreach ($comptesObligatoires as $compte) {
            if (! empty($compte)) {
                $comptesObligatoiresConfigures++;
                $comptesConfigures++;
            }
        }

        // Comptes optionnels
        $comptesOptionnels = $parametres->getComptesOptionnels();
        foreach ($comptesOptionnels as $compte) {
            if (! empty($compte)) {
                $comptesOptionnelsConfigures++;
                $comptesConfigures++;
            }
        }

        $stats['comptes_configures'] = $comptesConfigures;
        $stats['comptes_obligatoires_configures'] = $comptesObligatoiresConfigures;
        $stats['comptes_optionnels_configures'] = $comptesOptionnelsConfigures;

        return response()->json($stats);
    }

    /**
     * Obtenir les comptes manquants
     */
    public function getComptesManquants(): JsonResponse
    {
        $parametres = ParametreComptableMP::getParametres();
        $comptesManquants = $parametres->getComptesManquants();

        return response()->json([
            'comptes_manquants' => $comptesManquants,
            'total_manquants' => count($comptesManquants),
        ]);
    }

    /**
     * Réinitialiser les paramètres aux valeurs par défaut
     */
    public function reinitialiser(): JsonResponse
    {
        try {
            DB::beginTransaction();

            $parametres = ParametreComptableMP::first();

            if ($parametres) {
                // Réinitialiser aux valeurs par défaut
                $parametres->update([
                    'methode_valorisation' => 'cmup',
                    'seuil_alerte_jours' => 30,
                    'taux_tva_defaut' => 18.00,
                    'devise_principale' => 'XAF',
                    'updated_by' => Auth::id(),
                    'updated_by_uuid' => auth()->user()?->uuid,
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Paramètres réinitialisés avec succès',
                'data' => $parametres,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de la réinitialisation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Exporter les paramètres
     */
    public function export($format): JsonResponse
    {
        $parametres = ParametreComptableMP::getParametres();

        // Pour l'instant, retourner un message placeholder
        return response()->json([
            'message' => 'Export '.strtoupper($format).' des paramètres comptables - Fonctionnalité à implémenter',
            'data' => $parametres,
        ]);
    }

    /**
     * Récupérer les comptes par défaut pour la production
     */
    public function getComptesDefaut(): JsonResponse
    {
        $comptesDefaut = [
            // Production
            'production_cours' => [
                'compte' => '350000',
                'libelle' => 'Production en cours',
                'description' => 'Production en cours de fabrication',
            ],
            'produits_finis' => [
                'compte' => '370000',
                'libelle' => 'Stock de produits finis',
                'description' => 'Stock des produits finis',
            ],
            'cout_production' => [
                'compte' => '710000',
                'libelle' => 'Coût de production',
                'description' => 'Coût de production des produits',
            ],

            // Charges de Production
            'compte_salaires' => [
                'compte' => '641000',
                'libelle' => 'Salaires et charges sociales',
                'description' => 'Main d\'œuvre directe de production',
            ],
            'charges_indirectes' => [
                'compte' => '602000',
                'libelle' => 'Charges indirectes de production',
                'description' => 'Charges indirectes imputées à la production',
            ],
            'compte_amortissements' => [
                'compte' => '681000',
                'libelle' => 'Amortissements machines',
                'description' => 'Amortissements des machines de production',
            ],
            'compte_energie' => [
                'compte' => '605000',
                'libelle' => 'Énergie et utilités',
                'description' => 'Électricité, eau, gaz pour la production',
            ],
            'compte_entretien' => [
                'compte' => '606000',
                'libelle' => 'Entretien et réparations',
                'description' => 'Entretien des machines de production',
            ],
            'compte_emballages' => [
                'compte' => '608000',
                'libelle' => 'Emballages et conditionnement',
                'description' => 'Emballages pour les produits finis',
            ],
            'compte_qualite' => [
                'compte' => '609000',
                'libelle' => 'Contrôle qualité',
                'description' => 'Charges de contrôle qualité',
            ],
            'compte_transport_prod' => [
                'compte' => '624000',
                'libelle' => 'Transport de production',
                'description' => 'Transport interne de production',
            ],
            'compte_stock_encours' => [
                'compte' => '355000',
                'libelle' => 'Stock en cours de production',
                'description' => 'Stock des produits en cours',
            ],
            'compte_dechets' => [
                'compte' => '607000',
                'libelle' => 'Déchets et rebuts',
                'description' => 'Déchets de production',
            ],
            'compte_rendement' => [
                'compte' => '708000',
                'libelle' => 'Rendements et pertes',
                'description' => 'Rendements et pertes de production',
            ],

            // Articles Finis
            'stock_articles_finis' => [
                'compte' => '370000',
                'libelle' => 'Stock articles finis',
                'description' => 'Stock des articles finis produits',
            ],
            'cout_articles_finis' => [
                'compte' => '710000',
                'libelle' => 'Coût articles finis',
                'description' => 'Coût de production des articles finis',
            ],
            'vente_articles_finis' => [
                'compte' => '701000',
                'libelle' => 'Vente articles finis',
                'description' => 'Vente des articles finis',
            ],

            // Matières Premières Produites
            'stock_mp_produites' => [
                'compte' => '310000',
                'libelle' => 'Stock MP produites',
                'description' => 'Stock des matières premières produites',
            ],
            'cout_mp_produites' => [
                'compte' => '710000',
                'libelle' => 'Coût MP produites',
                'description' => 'Coût de production des MP',
            ],
            'vente_mp_produites' => [
                'compte' => '701000',
                'libelle' => 'Vente MP produites',
                'description' => 'Vente des matières premières produites',
            ],
        ];

        return response()->json([
            'comptes_defaut' => $comptesDefaut,
            'message' => 'Comptes par défaut récupérés avec succès',
        ]);
    }

    /**
     * Récupérer les comptes standards disponibles
     */
    public function getComptesStandards(): JsonResponse
    {
        try {
            // Version simplifiée pour test
            $comptesStandards = DB::table('comptes_standards')
                ->where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', 2)) // Utiliser directement l'ID 2
                ->orderBy('numero')
                ->limit(50) // Limiter à 50 comptes pour le test
                ->get(['numero', 'libelle', 'type']);

            $comptesTransformes = $comptesStandards->map(function ($compte) {
                return [
                    'numero' => $compte->numero,
                    'intitule' => $compte->libelle,
                    'type' => $compte->type,
                    'libelle_complet' => $compte->numero.' - '.$compte->libelle,
                ];
            });

            return response()->json([
                'comptes_standards' => $comptesTransformes,
                'comptes_par_type' => [],
                'total_comptes' => $comptesTransformes->count(),
                'plan_comptable' => 'Système Comptable OHADA',
                'debug_info' => [
                    'plan_id' => 2,
                    'test_simple' => true,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la récupération des comptes standards',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'comptes_standards' => [],
                'comptes_par_type' => [],
                'total_comptes' => 0,
            ], 500);
        }
    }

    /**
     * Créer un plan comptable par défaut avec quelques comptes de base
     */
    private function creerPlanComptableDefaut()
    {
        try {
            DB::beginTransaction();

            // Créer le plan comptable
            $planId = DB::table('plans_comptables_standards')->insertGetId([
                'code' => 'SYCOHADA',
                'nom' => 'Système Comptable OHADA',
                'pays' => 'OHADA',
                'version' => '2024',
                'description' => 'Plan comptable standard OHADA créé automatiquement',
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Comptes de base pour les matières premières
            $comptesBase = [
                ['numero' => '601000', 'libelle' => 'Achats de matières premières', 'type' => 'charge'],
                ['numero' => '401000', 'libelle' => 'Fournisseurs', 'type' => 'passif'],
                ['numero' => '310000', 'libelle' => 'Stock de matières premières', 'type' => 'actif'],
                ['numero' => '603000', 'libelle' => 'Variations de stock', 'type' => 'charge'],
                ['numero' => '350000', 'libelle' => 'Production en cours', 'type' => 'actif'],
                ['numero' => '370000', 'libelle' => 'Stock de produits finis', 'type' => 'actif'],
                ['numero' => '710000', 'libelle' => 'Coût de production', 'type' => 'charge'],
                ['numero' => '445600', 'libelle' => 'TVA déductible', 'type' => 'actif'],
                ['numero' => '445700', 'libelle' => 'TVA collectée', 'type' => 'passif'],
                ['numero' => '512000', 'libelle' => 'Banque', 'type' => 'tresorerie'],
                ['numero' => '530000', 'libelle' => 'Caisse', 'type' => 'tresorerie'],
                ['numero' => '403000', 'libelle' => 'Effets à payer', 'type' => 'passif'],
                ['numero' => '413000', 'libelle' => 'Effets à recevoir', 'type' => 'actif'],
                ['numero' => '680000', 'libelle' => 'Charges exceptionnelles', 'type' => 'charge'],
                ['numero' => '660000', 'libelle' => 'Charges financières', 'type' => 'charge'],
                ['numero' => '151000', 'libelle' => 'Provisions pour dépréciation', 'type' => 'actif'],
                ['numero' => '681000', 'libelle' => 'Dépréciations', 'type' => 'charge'],
                ['numero' => '606000', 'libelle' => 'Frais d\'achat', 'type' => 'charge'],
                ['numero' => '607000', 'libelle' => 'RRR sur achats', 'type' => 'charge'],
            ];

            // Insérer les comptes de base
            foreach ($comptesBase as $compte) {
                $compteStandard = [
                    'plan_standard_id' => $planId,
                    'plan_standard_uuid' => \App\Services\UuidForeignKeyResolver::keyValue('plans_comptables_standards', $planId),
                    'numero' => $compte['numero'],
                    'libelle' => $compte['libelle'],
                    'type' => $compte['type'],
                    'niveau' => 3,
                    'collectif' => false,
                    'obligatoire' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                DB::table('comptes_standards')->insert(
                    \App\Services\UuidForeignKeyResolver::pivotAttributes('comptes_standards', $compteStandard),
                );
            }

            DB::commit();

            return (object) [
                'id' => $planId,
                'nom' => 'Système Comptable OHADA',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Appliquer les comptes par défaut
     */
    public function appliquerComptesDefaut(): JsonResponse
    {
        try {
            DB::beginTransaction();

            $comptesDefaut = [
                // Production
                'production_cours' => '350000',
                'produits_finis' => '370000',
                'cout_production' => '710000',

                // Charges de Production
                'compte_salaires' => '641000',
                'charges_indirectes' => '602000',
                'compte_amortissements' => '681000',
                'compte_energie' => '605000',
                'compte_entretien' => '606000',
                'compte_emballages' => '608000',
                'compte_qualite' => '609000',
                'compte_transport_prod' => '624000',
                'compte_stock_encours' => '355000',
                'compte_dechets' => '607000',
                'compte_rendement' => '708000',

                // Articles Finis
                'stock_articles_finis' => '370000',
                'cout_articles_finis' => '710000',
                'vente_articles_finis' => '701000',

                // Matières Premières Produites
                'stock_mp_produites' => '310000',
                'cout_mp_produites' => '710000',
                'vente_mp_produites' => '701000',
            ];

            $parametres = ParametreComptableMP::first();

            if ($parametres) {
                $parametres->update($comptesDefaut);
            } else {
                ParametreComptableMP::create(array_merge($comptesDefaut, [
                    'methode_valorisation' => 'cmup',
                    'seuil_alerte_jours' => 30,
                    'taux_tva_defaut' => 18.00,
                    'devise_principale' => 'XAF',
                    'created_by' => Auth::id(),
                    'created_by_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id()),
                    'updated_by' => Auth::id(),
                    'updated_by_uuid' => auth()->user()?->uuid,
                ]));
            }

            DB::commit();

            return response()->json([
                'message' => 'Comptes par défaut appliqués avec succès',
                'data' => $comptesDefaut,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Erreur lors de l\'application des comptes par défaut',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Valider la configuration des paramètres
     */
    public function validerConfiguration(): JsonResponse
    {
        $parametres = ParametreComptableMP::getParametres();
        $comptesManquants = $parametres->getComptesManquants();

        $validation = [
            'valide' => empty($comptesManquants),
            'comptes_manquants' => $comptesManquants,
            'message' => empty($comptesManquants)
                ? 'Configuration valide'
                : 'Configuration incomplète - Comptes manquants : '.implode(', ', $comptesManquants),
        ];

        return response()->json($validation);
    }
}
