<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ancien identifiant du commercial par défaut, remplacé par la fiche
     * `COM0003` lors de la reconstruction de la table `commerciaux`.
     */
    private const LEGACY_DEFAULT_COMMERCIAL_ID = 3;

    /**
     * Colonnes legacy non nullables qui doivent pouvoir être vidées lorsque
     * leur cible a disparu : l'UUID devient alors la seule source de vérité.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const NULLABLE_LEGACY_COLUMNS = [
        ['lignes_bordereau_livraison', 'article_id'],
        ['lignes_livraison', 'article_id'],
        ['lignes_sorties_stock', 'article_id'],
        ['lignes_sorties_stock', 'sortie_stock_id'],
        ['mouvements_stock', 'article_id'],
        ['role_permissions', 'role_id'],
        ['user_roles', 'user_id'],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private const SIMPLE_MAPPINGS = [
        ['bons_commande', 'proforma_id', 'proforma_uuid', 'proformas'],
        ['ligne_factures', 'article_id', 'article_uuid', 'articles'],
        ['lignes_bordereau_livraison', 'article_id', 'article_uuid', 'articles'],
        ['lignes_livraison', 'article_id', 'article_uuid', 'articles'],
        ['lignes_sorties_stock', 'article_id', 'article_uuid', 'articles'],
        ['lignes_sorties_stock', 'sortie_stock_id', 'sortie_stock_uuid', 'sorties_stock'],
        ['mouvements_stock', 'article_id', 'article_uuid', 'articles'],
        ['paiements', 'utilisateur_id', 'utilisateur_uuid', 'users'],
        ['role_permissions', 'role_id', 'role_uuid', 'roles'],
        ['roles', 'parent_id', 'parent_uuid', 'roles'],
        ['user_roles', 'user_id', 'user_uuid', 'users'],
    ];

    /**
     * @var array<string, string>
     */
    private const ACTIVITY_LOG_TARGETS = [
        'App\\Models\\Livraison' => 'livraisons',
        'App\\Models\\BordereauLivraison' => 'bordereaux_livraison',
        'App\\Models\\BonCommande' => 'bons_commande',
        'App\\Models\\Proforma' => 'proformas',
        'App\\Models\\User' => 'users',
        'App\\Models\\Role' => 'roles',
        'App\\Models\\Agence' => 'agences',
        'App\\Models\\Commercial' => 'commerciaux',
        'App\\Models\\ClotureJournaliere' => 'clotures_journalieres',
        'App\\Models\\Client' => 'clients',
    ];

    public function up(): void
    {
        $this->allowNullLegacyColumns();

        $defaultCommercial = $this->resolveDefaultCommercial();

        foreach (self::SIMPLE_MAPPINGS as [$table, $idColumn, $uuidColumn, $targetTable]) {
            $this->repairColumn($table, $idColumn, $uuidColumn, $targetTable);
        }

        $this->repairCommercialColumns($defaultCommercial);
        $this->repairActivityLogs($defaultCommercial);
    }

    public function down(): void
    {
        // Les réparations de données ne sont pas réversibles.
    }

    private function allowNullLegacyColumns(): void
    {
        foreach (self::NULLABLE_LEGACY_COLUMNS as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            $definition = collect(Schema::getColumns($table))->firstWhere('name', $column);

            if ($definition === null || ($definition['nullable'] ?? true)) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) use ($column): void {
                $table->unsignedBigInteger($column)->nullable()->change();
            });
        }
    }

    /**
     * @return array{id: mixed, uuid: mixed}|null
     */
    private function resolveDefaultCommercial(): ?array
    {
        if (! Schema::hasTable('commerciaux')) {
            return null;
        }

        $query = DB::table('commerciaux');
        $uuid = config('import.default_commercial_uuid');

        if (filled($uuid) && Schema::hasColumn('commerciaux', 'uuid')) {
            $query->where('uuid', $uuid);
        } elseif (filled(config('import.default_commercial_id'))) {
            $query->where('id', config('import.default_commercial_id'));
        } elseif (Schema::hasColumn('commerciaux', 'code')) {
            $query->where('code', 'COM0003');
        } else {
            return null;
        }

        $commercial = $query->first();

        if ($commercial === null || blank($commercial->uuid ?? null)) {
            return null;
        }

        return ['id' => $commercial->id, 'uuid' => $commercial->uuid];
    }

    private function repairColumn(string $table, string $idColumn, string $uuidColumn, string $targetTable): void
    {
        if (
            ! Schema::hasTable($table)
            || ! Schema::hasColumn($table, 'id')
            || ! Schema::hasColumn($table, $idColumn)
            || ! Schema::hasColumn($table, $uuidColumn)
            || ! Schema::hasTable($targetTable)
            || ! Schema::hasColumn($targetTable, 'id')
            || ! Schema::hasColumn($targetTable, 'uuid')
        ) {
            return;
        }

        DB::table($table)
            ->select('id', $idColumn)
            ->whereNull($uuidColumn)
            ->whereNotNull($idColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table, $idColumn, $uuidColumn, $targetTable): void {
                foreach ($rows as $row) {
                    $uuid = DB::table($targetTable)
                        ->where('id', $row->{$idColumn})
                        ->value('uuid');

                    DB::table($table)->where('id', $row->id)->update(
                        $uuid === null
                            ? [$idColumn => null]
                            : [$uuidColumn => $uuid]
                    );
                }
            });
    }

    /**
     * @param  array{id: mixed, uuid: mixed}|null  $defaultCommercial
     */
    private function repairCommercialColumns(?array $defaultCommercial): void
    {
        if ($defaultCommercial === null) {
            return;
        }

        foreach (['facture_vente_directs', 'bons_commande', 'factures', 'proformas'] as $table) {
            if (
                ! Schema::hasTable($table)
                || ! Schema::hasColumn($table, 'id')
                || ! Schema::hasColumn($table, 'commercial_id')
                || ! Schema::hasColumn($table, 'commercial_uuid')
            ) {
                continue;
            }

            DB::table($table)
                ->where('commercial_id', self::LEGACY_DEFAULT_COMMERCIAL_ID)
                ->whereNull('commercial_uuid')
                ->update([
                    'commercial_id' => $defaultCommercial['id'],
                    'commercial_uuid' => $defaultCommercial['uuid'],
                ]);
        }
    }

    /**
     * @param  array{id: mixed, uuid: mixed}|null  $defaultCommercial
     */
    private function repairActivityLogs(?array $defaultCommercial): void
    {
        if (
            ! Schema::hasTable('activity_logs')
            || ! Schema::hasColumn('activity_logs', 'id')
            || ! Schema::hasColumn('activity_logs', 'model_type')
            || ! Schema::hasColumn('activity_logs', 'model_id')
            || ! Schema::hasColumn('activity_logs', 'model_uuid')
        ) {
            return;
        }

        DB::table('activity_logs')
            ->select('id', 'model_type', 'model_id')
            ->whereNull('model_uuid')
            ->whereNotNull('model_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($defaultCommercial): void {
                foreach ($rows as $row) {
                    if (
                        $row->model_type === 'App\\Models\\Commercial'
                        && (int) $row->model_id === self::LEGACY_DEFAULT_COMMERCIAL_ID
                        && $defaultCommercial !== null
                    ) {
                        DB::table('activity_logs')->where('id', $row->id)->update([
                            'model_id' => $defaultCommercial['id'],
                            'model_uuid' => $defaultCommercial['uuid'],
                        ]);

                        continue;
                    }

                    $targetTable = self::ACTIVITY_LOG_TARGETS[$row->model_type] ?? null;
                    $uuid = null;

                    if (
                        $targetTable !== null
                        && Schema::hasTable($targetTable)
                        && Schema::hasColumn($targetTable, 'id')
                        && Schema::hasColumn($targetTable, 'uuid')
                    ) {
                        $uuid = DB::table($targetTable)
                            ->where('id', $row->model_id)
                            ->value('uuid');
                    }

                    DB::table('activity_logs')->where('id', $row->id)->update(
                        $uuid === null
                            ? ['model_id' => null]
                            : ['model_uuid' => $uuid]
                    );
                }
            });
    }
};
