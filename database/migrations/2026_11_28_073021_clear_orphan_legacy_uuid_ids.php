<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paires legacy/UUID dont l'identifiant legacy pointe vers une cible supprimée.
     * L'UUID reste la source de vérité : les identifiants caducs sont vidés.
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private const PAIRS = [
        ['activity_logs', 'user_id', 'user_uuid', 'users'],
        ['remises', 'created_by', 'created_by_uuid', 'users'],
        ['remises', 'updated_by', 'updated_by_uuid', 'users'],
        ['taux_tvas', 'created_by', 'created_by_uuid', 'users'],
        ['types_avoir', 'created_by', 'created_by_uuid', 'users'],
        ['types_avoir', 'updated_by', 'updated_by_uuid', 'users'],
        ['user_roles', 'assigned_by', 'assigned_by_uuid', 'users'],
        ['livraison_point_articles', 'livraison_point_id', 'livraison_point_uuid', 'livraison_points'],
    ];

    public function up(): void
    {
        foreach (self::PAIRS as [$table, $idColumn, $uuidColumn, $targetTable]) {
            $this->repairPair($table, $idColumn, $uuidColumn, $targetTable);
        }
    }

    public function down(): void
    {
        // Les réparations de données ne sont pas réversibles.
    }

    private function repairPair(string $table, string $idColumn, string $uuidColumn, string $targetTable): void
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

        $this->allowNull($table, $idColumn);

        DB::table($table)
            ->select('id', $idColumn)
            ->whereNotNull($idColumn)
            ->where(function ($query) use ($uuidColumn): void {
                $query->whereNull($uuidColumn)->orWhere($uuidColumn, '');
            })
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

    private function allowNull(string $table, string $column): void
    {
        $definition = collect(Schema::getColumns($table))->firstWhere('name', $column);

        if ($definition === null || ($definition['nullable'] ?? true)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column): void {
            $blueprint->unsignedBigInteger($column)->nullable()->change();
        });
    }
};
