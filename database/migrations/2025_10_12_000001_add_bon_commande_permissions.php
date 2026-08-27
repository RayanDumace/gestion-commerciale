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
        $permissions = [
            // ==================== MODULE VENTE - BON DE COMMANDE ====================
            [
                'name' => 'view.bon_commande',
                'display_name' => 'Voir Bon de Commande',
                'module' => 'vente',
                'action' => 'view',
                'resource' => 'bon_commande',
                'description' => 'Permet de consulter les bons de commande',
                'is_active' => true,
                'is_system' => false,
            ],
            [
                'name' => 'create.bon_commande',
                'display_name' => 'Créer Bon de Commande',
                'module' => 'vente',
                'action' => 'create',
                'resource' => 'bon_commande',
                'description' => 'Permet de créer des bons de commande',
                'is_active' => true,
                'is_system' => false,
            ],
            [
                'name' => 'edit.bon_commande',
                'display_name' => 'Modifier Bon de Commande',
                'module' => 'vente',
                'action' => 'edit',
                'resource' => 'bon_commande',
                'description' => 'Permet de modifier des bons de commande en brouillon',
                'is_active' => true,
                'is_system' => false,
            ],
            [
                'name' => 'delete.bon_commande',
                'display_name' => 'Supprimer Bon de Commande',
                'module' => 'vente',
                'action' => 'delete',
                'resource' => 'bon_commande',
                'description' => 'Permet de supprimer des bons de commande en brouillon',
                'is_active' => true,
                'is_system' => false,
            ],
            [
                'name' => 'confirm.bon_commande',
                'display_name' => 'Confirmer Bon de Commande',
                'module' => 'vente',
                'action' => 'confirm',
                'resource' => 'bon_commande',
                'description' => 'Permet de confirmer des bons de commande (brouillon → confirmé)',
                'is_active' => true,
                'is_system' => false,
            ],
            [
                'name' => 'validate.bon_commande',
                'display_name' => 'Valider Bon de Commande',
                'module' => 'vente',
                'action' => 'validate',
                'resource' => 'bon_commande',
                'description' => 'Permet de valider des bons de commande (confirmé → validé)',
                'is_active' => true,
                'is_system' => false,
            ],
            [
                'name' => 'convert.bon_commande',
                'display_name' => 'Convertir BC en Facture',
                'module' => 'vente',
                'action' => 'convert',
                'resource' => 'bon_commande',
                'description' => 'Permet de convertir un bon de commande validé en facture',
                'is_active' => true,
                'is_system' => false,
            ],
        ];

        foreach ($permissions as $permission) {
            // Vérifier si la permission n'existe pas déjà
            $exists = DB::table('permissions')
                ->where('name', $permission['name'])
                ->exists();

            if (!$exists) {
                DB::table('permissions')->insert(array_merge($permission, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Supprimer les permissions du bon de commande
        DB::table('permissions')
            ->where('resource', 'bon_commande')
            ->delete();
    }
};

