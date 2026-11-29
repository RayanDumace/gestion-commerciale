<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** @var list<string> */
    private array $tables = [
        'activity_logs',
        'agences',
        'alertes_creances',
        'articles',
        'avoirs',
        'banques',
        'billing_formats',
        'bons_commande',
        'bordereaux_livraison',
        'caisses',
        'caissier_caisse',
        'caissiers',
        'categorie_articles',
        'categorie_marchandises',
        'categories_mp',
        'chiffres_affaires',
        'clients',
        'clotures_journalieres',
        'commerciaux',
        'composants_ordre_production',
        'composants_production',
        'comptes_bancaires',
        'comptes_comptables_tresorerie',
        'comptes_standards',
        'conditionnements',
        'conversions_bordereau_factures',
        'ecriture_comptable_productions',
        'ecritures_comptables',
        'ecritures_comptables_production',
        'entrees_stock',
        'facture_vente_directs',
        'factures',
        'inventaires',
        'ligne_bons_commande',
        'ligne_facture_vente_directs',
        'ligne_factures',
        'ligne_inventaires',
        'ligne_location_prolongations',
        'ligne_location_retours',
        'ligne_locations',
        'ligne_ordre_production_m_p_s',
        'ligne_ordre_production_marchandises',
        'ligne_proformas',
        'lignes_avoirs',
        'lignes_bordereau_livraison',
        'lignes_ecritures',
        'lignes_entree_stock',
        'lignes_livraison',
        'lignes_ordre_production',
        'lignes_sorties_stock',
        'livraison_point_articles',
        'livraison_points',
        'livraison_positions',
        'livraisons',
        'location_prolongations',
        'location_retours',
        'locations',
        'magasiniers',
        'marchandises',
        'marchandises_produites',
        'matieres_premieres',
        'matieres_premieres_produites',
        'mode_paiements',
        'motifs_remise',
        'mouvements_caisse',
        'mouvements_stock',
        'mouvements_stock_production',
        'operations_bancaires',
        'ordre_production_m_p_s',
        'ordre_production_marchandises',
        'ordres_production',
        'paiements',
        'parametre_comptable_stocks',
        'parametre_societes',
        'parametres_comptables_gescom',
        'parametres_comptables_gespro',
        'parametres_comptables_mp',
        'parametres_facturation',
        'permissions',
        'plans_comptables_standards',
        'productions',
        'proformas',
        'remise_motif',
        'remises',
        'role_permissions',
        'roles',
        'series_lots',
        'sorties_stock',
        'sorties_stock_mp',
        'stock_movements',
        'stock_production',
        'stocks_par_agence',
        'suivi_creance_actions',
        'suivi_creances',
        'taux_precomptes',
        'taux_tvas',
        'tournees',
        'transporteurs',
        'type_elements_comptes',
        'types_avoir',
        'user_permissions',
        'user_presences',
        'user_roles',
        'users',
        'utilisateurs',
        'vendeurs',
        'villes',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'uuid')) {
                    if (Schema::hasColumn($tableName, 'id')) {
                        $table->uuid('uuid')->nullable()->after('id');
                    } else {
                        $table->uuid('uuid')->nullable();
                    }
                }
            });

            $this->fillUuids($tableName);

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'uuid')) {
                    $table->unique('uuid', $tableName.'_uuid_unique');
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'uuid')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropUnique($tableName.'_uuid_unique');
                $table->dropColumn('uuid');
            });
        }
    }

    private function fillUuids(string $tableName): void
    {
        if (Schema::hasColumn($tableName, 'id')) {
            DB::table($tableName)->whereNull('uuid')->orderBy('id')->chunkById(100, function ($rows) use ($tableName): void {
                foreach ($rows as $row) {
                    DB::table($tableName)->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
                }
            });

            return;
        }

        DB::table($tableName)->whereNull('uuid')->get()->each(function ($row) use ($tableName): void {
            $key = (array) $row;
            unset($key['uuid']);
            $query = DB::table($tableName);
            foreach ($key as $column => $value) {
                $query->where($column, $value);
            }
            $query->update(['uuid' => (string) Str::uuid()]);
        });
    }
};
