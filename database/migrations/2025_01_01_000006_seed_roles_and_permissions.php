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
        // 1. Insérer les rôles de base
        $this->seedRoles();

        // 2. Insérer les permissions basées sur le viewMap
        $this->seedPermissions();

        // 3. Associer les permissions aux rôles par défaut
        $this->seedRolePermissions();
    }

    /**
     * Insérer les rôles de base
     */
    private function seedRoles(): void
    {
        $roles = [
            // Rôles principaux
            [
                'name' => 'super_admin',
                'display_name' => 'Super Administrateur',
                'description' => 'Accès total à l\'application, gestion des rôles et permissions',
                'parent_id' => null,
                'level' => 0,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'commercial',
                'display_name' => 'Commercial',
                'description' => 'Rôle principal pour les commerciaux',
                'parent_id' => null,
                'level' => 1,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'vendeur',
                'display_name' => 'Vendeur',
                'description' => 'Rôle principal pour les vendeurs',
                'parent_id' => null,
                'level' => 1,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'caissier',
                'display_name' => 'Caissier',
                'description' => 'Rôle principal pour les caissiers',
                'parent_id' => null,
                'level' => 1,
                'is_system' => true,
                'is_active' => true,
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->insert(array_merge($role, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        // Récupérer les IDs des rôles principaux pour les sous-rôles
        $commercialId = DB::table('roles')->where('name', 'commercial')->first()->id;
        $vendeurId = DB::table('roles')->where('name', 'vendeur')->first()->id;
        $caissierId = DB::table('roles')->where('name', 'caissier')->first()->id;

        // Sous-rôles
        $subRoles = [
            // Sous-rôles Commercial
            [
                'name' => 'commercial_standard',
                'display_name' => 'Commercial Standard',
                'description' => 'Commercial de base avec accès limité',
                'parent_id' => $commercialId,
                'level' => 2,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'commercial_senior',
                'display_name' => 'Commercial Senior',
                'description' => 'Commercial expérimenté avec plus d\'accès',
                'parent_id' => $commercialId,
                'level' => 3,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'chef_commercial',
                'display_name' => 'Chef Commercial',
                'description' => 'Chef d\'équipe commercial avec gestion des équipes',
                'parent_id' => $commercialId,
                'level' => 4,
                'is_system' => true,
                'is_active' => true,
            ],

            // Sous-rôles Vendeur
            [
                'name' => 'vendeur_standard',
                'display_name' => 'Vendeur Standard',
                'description' => 'Vendeur de base avec accès aux ventes',
                'parent_id' => $vendeurId,
                'level' => 2,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'vendeur_confirme',
                'display_name' => 'Vendeur Confirmé',
                'description' => 'Vendeur expérimenté avec accès aux statistiques',
                'parent_id' => $vendeurId,
                'level' => 3,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'chef_vente',
                'display_name' => 'Chef de Vente',
                'description' => 'Chef des vendeurs avec gestion d\'équipe',
                'parent_id' => $vendeurId,
                'level' => 4,
                'is_system' => true,
                'is_active' => true,
            ],

            // Sous-rôles Caissier
            [
                'name' => 'caissier_standard',
                'display_name' => 'Caissier Standard',
                'description' => 'Caissier de base avec encaissements/décaissements',
                'parent_id' => $caissierId,
                'level' => 2,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'superviseur_caisse',
                'display_name' => 'Superviseur Caisse',
                'description' => 'Superviseur des caissiers avec gestion des caisses',
                'parent_id' => $caissierId,
                'level' => 3,
                'is_system' => true,
                'is_active' => true,
            ],
            [
                'name' => 'chef_caisse',
                'display_name' => 'Chef de Caisse',
                'description' => 'Chef des caissiers avec gestion complète',
                'parent_id' => $caissierId,
                'level' => 4,
                'is_system' => true,
                'is_active' => true,
            ],
        ];

        foreach ($subRoles as $role) {
            DB::table('roles')->insert(array_merge($role, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    /**
     * Insérer les permissions basées sur le viewMap
     */
    private function seedPermissions(): void
    {
        // Permissions basées sur le viewMap de Accueil.vue
        $permissions = [
            // Paramétrage
            ['name' => 'view.villes', 'display_name' => 'Voir Villes', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'villes'],
            ['name' => 'view.agence', 'display_name' => 'Voir Agence', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'agence'],
            ['name' => 'view.parametre_societe', 'display_name' => 'Voir Paramètre société', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'parametre_societe'],
            ['name' => 'view.utilisateurs', 'display_name' => 'Voir Paramètre ROOT', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'utilisateurs'],
            ['name' => 'view.gestion_acces', 'display_name' => 'Voir Gestion des accès', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'gestion_acces'],
            ['name' => 'view.import', 'display_name' => 'Voir Import', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'import'],
            ['name' => 'view.export', 'display_name' => 'Voir Export', 'module' => 'parametrage', 'action' => 'view', 'resource' => 'export'],

            // Commercial
            ['name' => 'view.liste_client', 'display_name' => 'Voir Liste client', 'module' => 'commercial', 'action' => 'view', 'resource' => 'liste_client'],
            ['name' => 'view.commerciaux', 'display_name' => 'Voir Commerciaux', 'module' => 'commercial', 'action' => 'view', 'resource' => 'commerciaux'],
            ['name' => 'view.chiffre_affaire', 'display_name' => 'Voir Chiffre d\'affaire', 'module' => 'commercial', 'action' => 'view', 'resource' => 'chiffre_affaire'],
            ['name' => 'view.gestion_creances', 'display_name' => 'Voir Gestion des Créances', 'module' => 'commercial', 'action' => 'view', 'resource' => 'gestion_creances'],
            ['name' => 'view.vue_ensemble', 'display_name' => 'Voir Vue d\'ensemble', 'module' => 'commercial', 'action' => 'view', 'resource' => 'vue_ensemble'],

            // Vente
            ['name' => 'view.facture_vente_direct', 'display_name' => 'Voir Facture vente direct', 'module' => 'vente', 'action' => 'view', 'resource' => 'facture_vente_direct'],
            ['name' => 'view.facture_avoir', 'display_name' => 'Voir Facture avoir', 'module' => 'vente', 'action' => 'view', 'resource' => 'facture_avoir'],
            ['name' => 'view.gestion_livraisons', 'display_name' => 'Voir Gestion des Livraisons', 'module' => 'vente', 'action' => 'view', 'resource' => 'gestion_livraisons'],
            ['name' => 'view.transporteurs', 'display_name' => 'Voir Transporteurs', 'module' => 'vente', 'action' => 'view', 'resource' => 'transporteurs'],
            ['name' => 'view.facture', 'display_name' => 'Voir Facture', 'module' => 'vente', 'action' => 'view', 'resource' => 'facture'],
            ['name' => 'view.proforma', 'display_name' => 'Voir Proforma', 'module' => 'vente', 'action' => 'view', 'resource' => 'proforma'],
            ['name' => 'view.vendeur', 'display_name' => 'Voir Vendeur', 'module' => 'vente', 'action' => 'view', 'resource' => 'vendeur'],

            // Stock
            ['name' => 'view.familles_articles', 'display_name' => 'Voir Familles articles', 'module' => 'stock', 'action' => 'view', 'resource' => 'familles_articles'],
            ['name' => 'view.liste_article', 'display_name' => 'Voir Liste article', 'module' => 'stock', 'action' => 'view', 'resource' => 'liste_article'],
            ['name' => 'view.entree_stock', 'display_name' => 'Voir Entrée stock', 'module' => 'stock', 'action' => 'view', 'resource' => 'entree_stock'],
            ['name' => 'view.sortie_stock', 'display_name' => 'Voir Sortie stock', 'module' => 'stock', 'action' => 'view', 'resource' => 'sortie_stock'],
            ['name' => 'view.saisie_inventaire', 'display_name' => 'Voir Saisie inventaire', 'module' => 'stock', 'action' => 'view', 'resource' => 'saisie_inventaire'],

            // Trésorerie/Caisse
            ['name' => 'view.banque', 'display_name' => 'Voir Banque', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'banque'],
            ['name' => 'view.cloture_journaliere', 'display_name' => 'Voir Clôture journalière', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'cloture_journaliere'],
            ['name' => 'view.saisie_avance_achat', 'display_name' => 'Voir Saisie avance sur achat', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'saisie_avance_achat'],
            ['name' => 'view.saisie_encaissement', 'display_name' => 'Voir Saisie encaissement', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'saisie_encaissement'],
            ['name' => 'view.saisie_decaissement', 'display_name' => 'Voir Saisie décaissement', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'saisie_decaissement'],
            ['name' => 'view.gestion_mouvements_caisse', 'display_name' => 'Voir Gestion mouvements caisse', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'gestion_mouvements_caisse'],
            ['name' => 'view.gestion_caissiers', 'display_name' => 'Voir Gestion caissiers', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'gestion_caissiers'],
            ['name' => 'view.configuration_caisses', 'display_name' => 'Voir Configuration caisses', 'module' => 'tresorerie', 'action' => 'view', 'resource' => 'configuration_caisses'],

            // Production
            ['name' => 'view.ordre_production', 'display_name' => 'Voir Ordre de production', 'module' => 'production', 'action' => 'view', 'resource' => 'ordre_production'],
            ['name' => 'view.production', 'display_name' => 'Voir Production', 'module' => 'production', 'action' => 'view', 'resource' => 'production'],
        ];

        foreach ($permissions as $permission) {
            DB::table('permissions')->insert(array_merge($permission, [
                'is_system' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    /**
     * Associer les permissions aux rôles par défaut
     */
    private function seedRolePermissions(): void
    {
        // Récupérer les IDs des rôles
        $roleIds = DB::table('roles')->pluck('id', 'name')->toArray();
        $permissionIds = DB::table('permissions')->pluck('id', 'name')->toArray();

        $rolePermissions = [
            // Super Admin - Accès à tout
            'super_admin' => array_keys($permissionIds),

            // Caissier Standard - Accès de base
            'caissier_standard' => [
                'view.saisie_encaissement',
                'view.saisie_decaissement',
                'view.gestion_mouvements_caisse',
            ],

            // Superviseur Caisse - Accès étendu
            'superviseur_caisse' => [
                'view.saisie_encaissement',
                'view.saisie_decaissement',
                'view.gestion_mouvements_caisse',
                'view.gestion_caissiers',
                'view.configuration_caisses',
            ],

            // Chef de Caisse - Accès complet trésorerie
            'chef_caisse' => [
                'view.saisie_encaissement',
                'view.saisie_decaissement',
                'view.gestion_mouvements_caisse',
                'view.gestion_caissiers',
                'view.configuration_caisses',
                'view.cloture_journaliere',
                'view.banque',
                'view.saisie_avance_achat',
            ],

            // Commercial Standard
            'commercial_standard' => [
                'view.liste_client',
                'view.commerciaux',
                'view.chiffre_affaire',
                'view.vue_ensemble',
            ],

            // Vendeur Standard
            'vendeur_standard' => [
                'view.facture_vente_direct',
                'view.gestion_livraisons',
                'view.transporteurs',
                'view.facture',
                'view.proforma',
                'view.vendeur',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $roleId = $roleIds[$roleName] ?? null;
            if (!$roleId) continue;

            foreach ($permissionNames as $permissionName) {
                $permissionId = $permissionIds[$permissionName] ?? null;
                if (!$permissionId) continue;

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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer les données dans l'ordre inverse
        DB::table('role_permissions')->truncate();
        DB::table('permissions')->truncate();
        DB::table('roles')->truncate();
    }
};
