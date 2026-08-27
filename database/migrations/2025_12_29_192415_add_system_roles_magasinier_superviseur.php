<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Créer les rôles système manquants
        $this->createSystemRoles();

        // 2. Associer les permissions aux rôles
        $this->assignPermissionsToRoles();
    }

    /**
     * Créer les rôles système manquants
     */
    private function createSystemRoles(): void
    {
        // Récupérer les IDs des rôles parents
        $caissierId = DB::table('roles')->where('name', 'caissier')->first()?->id;
        $commercialId = DB::table('roles')->where('name', 'commercial')->first()?->id;
        $vendeurId = DB::table('roles')->where('name', 'vendeur')->first()?->id;

        $roles = [
            // Rôle Magasinier
            [
                'name' => 'magasinier',
                'display_name' => 'Magasinier',
                'description' => 'Rôle principal pour les magasiniers - Gestion des stocks et inventaires',
                'parent_id' => null,
                'level' => 1,
                'is_system' => true,
                'is_active' => true,
            ],
        ];

        foreach ($roles as $role) {
            // Vérifier si le rôle existe déjà
            $exists = DB::table('roles')->where('name', $role['name'])->exists();
            
            if (!$exists) {
                DB::table('roles')->insert(array_merge($role, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // Récupérer l'ID du magasinier après création
        $magasinierId = DB::table('roles')->where('name', 'magasinier')->first()?->id;

        // Créer les superviseurs spécifiques pour chaque domaine
        $superviseurs = [
            // Superviseur Caissier (vérifier si superviseur_caisse existe déjà)
            [
                'name' => 'superviseur_caissier',
                'display_name' => 'Superviseur Caissier',
                'description' => 'Superviseur des caissiers avec gestion des caisses et validations',
                'parent_id' => $caissierId,
                'level' => 3,
                'is_system' => true,
                'is_active' => true,
            ],
            // Superviseur Commercial
            [
                'name' => 'superviseur_commercial',
                'display_name' => 'Superviseur Commercial',
                'description' => 'Superviseur des commerciaux avec gestion des équipes et rapports',
                'parent_id' => $commercialId,
                'level' => 3,
                'is_system' => true,
                'is_active' => true,
            ],
            // Superviseur Vendeur
            [
                'name' => 'superviseur_vendeur',
                'display_name' => 'Superviseur Vendeur',
                'description' => 'Superviseur des vendeurs avec gestion des ventes et livraisons',
                'parent_id' => $vendeurId,
                'level' => 3,
                'is_system' => true,
                'is_active' => true,
            ],
            // Superviseur Magasinier
            [
                'name' => 'superviseur_magasinier',
                'display_name' => 'Superviseur Magasinier',
                'description' => 'Superviseur des magasiniers avec gestion des stocks et inventaires',
                'parent_id' => $magasinierId,
                'level' => 3,
                'is_system' => true,
                'is_active' => true,
            ],
        ];

        foreach ($superviseurs as $superviseur) {
            $exists = DB::table('roles')->where('name', $superviseur['name'])->exists();
            if (!$exists) {
                DB::table('roles')->insert(array_merge($superviseur, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // Sous-rôles Magasinier (optionnels)
        if ($magasinierId) {
            $subRolesMagasinier = [
                [
                    'name' => 'magasinier_standard',
                    'display_name' => 'Magasinier Standard',
                    'description' => 'Magasinier de base avec accès aux opérations de stock',
                    'parent_id' => $magasinierId,
                    'level' => 2,
                    'is_system' => true,
                    'is_active' => true,
                ],
                [
                    'name' => 'magasinier_senior',
                    'display_name' => 'Magasinier Senior',
                    'description' => 'Magasinier expérimenté avec accès aux inventaires et rapports',
                    'parent_id' => $magasinierId,
                    'level' => 3,
                    'is_system' => true,
                    'is_active' => true,
                ],
            ];

            foreach ($subRolesMagasinier as $subRole) {
                $exists = DB::table('roles')->where('name', $subRole['name'])->exists();
                if (!$exists) {
                    DB::table('roles')->insert(array_merge($subRole, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]));
                }
            }
        }
    }

    /**
     * Associer les permissions aux rôles
     */
    private function assignPermissionsToRoles(): void
    {
        // Récupérer les IDs des rôles
        $roleIds = DB::table('roles')->pluck('id', 'name')->toArray();
        
        // Récupérer les IDs des permissions
        $permissionIds = DB::table('permissions')->pluck('id', 'name')->toArray();

        // Définir les permissions pour chaque rôle
        $rolePermissions = [
            // Magasinier - Permissions de base pour la gestion de stock
            'magasinier' => [
                'view.liste_article',
                'view.familles_articles',
                'view.entree_stock',
                'view.sortie_stock',
                'view.saisie_inventaire',
                'view.stocks_par_entrepot',
                'create.entree_stock',
                'create.sortie_stock',
                'create.saisie_inventaire',
            ],

            // Magasinier Standard - Permissions de base
            'magasinier_standard' => [
                'view.liste_article',
                'view.familles_articles',
                'view.entree_stock',
                'view.sortie_stock',
                'view.saisie_inventaire',
                'view.stocks_par_entrepot',
                'create.entree_stock',
                'create.sortie_stock',
                'create.saisie_inventaire',
            ],

            // Magasinier Senior - Permissions étendues
            'magasinier_senior' => [
                'view.liste_article',
                'view.familles_articles',
                'view.entree_stock',
                'view.sortie_stock',
                'view.saisie_inventaire',
                'view.liste_inventaires',
                'view.stocks_par_entrepot',
                'view.mouvements_stock',
                'view.liste_mouvement_entree_sortie', // Utiliser le nom exact de la permission
                'view.sortie_stock_mp',
                'create.entree_stock',
                'create.sortie_stock',
                'create.saisie_inventaire',
            ],

            // Superviseur Caissier - Permissions de supervision des caisses
            'superviseur_caissier' => [
                // Permissions de base caissier
                'view.saisie_encaissement',
                'view.saisie_decaissement',
                'view.gestion_mouvements_caisse',
                // Permissions de supervision
                'view.gestion_caissiers',
                'view.configuration_caisses',
                'view.cloture_journaliere',
                'view.banque',
                'view.tresorerie',
                // Rapports
                'view.tableau_de_bord',
            ],

            // Superviseur Caisse (existant) - Permissions de supervision des caisses
            'superviseur_caisse' => [
                // Permissions de base caissier
                'view.saisie_encaissement',
                'view.saisie_decaissement',
                'view.gestion_mouvements_caisse',
                // Permissions de supervision
                'view.gestion_caissiers',
                'view.configuration_caisses',
                'view.cloture_journaliere',
                'view.banque',
                'view.tresorerie',
                // Rapports
                'view.tableau_de_bord',
            ],

            // Superviseur Commercial - Permissions de supervision des commerciaux
            'superviseur_commercial' => [
                // Permissions de base commercial
                'view.liste_client',
                'view.commerciaux',
                'view.chiffre_affaire',
                'view.vue_ensemble',
                'view.gestion_creances',
                // Permissions de supervision
                'view.tableau_de_bord',
                // Gestion des équipes commerciales
                'create.commerciaux',
                'edit.commerciaux',
            ],

            // Superviseur Vendeur - Permissions de supervision des vendeurs
            'superviseur_vendeur' => [
                // Permissions de base vendeur
                'view.facture_vente_direct',
                'view.gestion_livraisons',
                'view.transporteurs',
                'view.facture',
                'view.proforma',
                'view.vendeur',
                // Permissions de supervision
                'view.tableau_de_bord',
                'view.chiffre_affaire',
                // Gestion des vendeurs
                'create.vendeur',
                'edit.vendeur',
                // Validations
                'validate.facture',
                'validate.proforma',
            ],

            // Superviseur Magasinier - Permissions de supervision des magasiniers
            'superviseur_magasinier' => [
                // Permissions de base magasinier
                'view.liste_article',
                'view.familles_articles',
                'view.entree_stock',
                'view.sortie_stock',
                'view.saisie_inventaire',
                'view.stocks_par_entrepot',
                'create.entree_stock',
                'create.sortie_stock',
                'create.saisie_inventaire',
                // Permissions de supervision
                'view.liste_inventaires',
                'view.mouvements_stock',
                'view.liste_mouvement_entree_sortie',
                'view.sortie_stock_mp',
                'view.tableau_de_bord',
                // Validations
                'validate.entree_stock',
                'validate.sortie_stock',
                'validate.saisie_inventaire',
            ],

            // Vérifier et compléter les permissions pour les rôles existants
            // Caissier - Permissions de base (si pas déjà assignées)
            'caissier' => [
                'view.saisie_encaissement',
                'view.saisie_decaissement',
                'view.gestion_mouvements_caisse',
            ],

            // Commercial - Permissions de base (si pas déjà assignées)
            'commercial' => [
                'view.liste_client',
                'view.commerciaux',
                'view.chiffre_affaire',
                'view.vue_ensemble',
                'view.gestion_creances',
            ],

            // Vendeur - Permissions de base (si pas déjà assignées)
            'vendeur' => [
                'view.facture_vente_direct',
                'view.gestion_livraisons',
                'view.transporteurs',
                'view.facture',
                'view.proforma',
                'view.vendeur',
            ],
        ];

        // Associer les permissions aux rôles
        foreach ($rolePermissions as $roleName => $permissionNames) {
            $roleId = $roleIds[$roleName] ?? null;
            if (!$roleId) {
                continue; // Le rôle n'existe pas, passer au suivant
            }

            foreach ($permissionNames as $permissionName) {
                $permissionId = $permissionIds[$permissionName] ?? null;
                if (!$permissionId) {
                    continue; // La permission n'existe pas, passer au suivant
                }

                // Vérifier si l'association existe déjà
                $exists = DB::table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (!$exists) {
                    DB::table('role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'granted' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Récupérer les IDs des rôles à supprimer
        $roleNames = [
            'magasinier',
            'superviseur_caissier',
            'superviseur_commercial',
            'superviseur_vendeur',
            'superviseur_magasinier',
            'magasinier_standard',
            'magasinier_senior'
        ];
        $roleIds = DB::table('roles')
            ->whereIn('name', $roleNames)
            ->pluck('id')
            ->toArray();

        if (!empty($roleIds)) {
            // Supprimer les associations de permissions
            DB::table('role_permissions')
                ->whereIn('role_id', $roleIds)
                ->delete();

            // Supprimer les associations utilisateurs-rôles
            DB::table('user_roles')
                ->whereIn('role_id', $roleIds)
                ->delete();

            // Supprimer les rôles
            DB::table('roles')
                ->whereIn('id', $roleIds)
                ->delete();
        }
    }
};
