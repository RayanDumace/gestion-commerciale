<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les autres documents portent déjà les UUID de leurs documents sources.
     * Les factures importées n'avaient pas ces deux colonnes : on les ajoute et
     * on les remplit depuis les identifiants legacy existants.
     */
    public function up(): void
    {
        if (! Schema::hasTable('factures')) {
            return;
        }

        $this->addUuidColumn('source_proforma_uuid');
        $this->addUuidColumn('source_bon_commande_uuid');

        $this->backfillFromId('source_proforma_uuid', 'source_proforma_id', 'proformas');
        $this->backfillFromId('source_bon_commande_uuid', 'source_bon_commande_id', 'bons_commande');
    }

    public function down(): void
    {
        if (! Schema::hasTable('factures')) {
            return;
        }

        Schema::table('factures', function (Blueprint $table): void {
            if (Schema::hasColumn('factures', 'source_proforma_uuid')) {
                $table->dropColumn('source_proforma_uuid');
            }

            if (Schema::hasColumn('factures', 'source_bon_commande_uuid')) {
                $table->dropColumn('source_bon_commande_uuid');
            }
        });
    }

    private function addUuidColumn(string $column): void
    {
        if (Schema::hasColumn('factures', $column)) {
            return;
        }

        Schema::table('factures', function (Blueprint $table) use ($column): void {
            $table->string($column)->nullable();
        });
    }

    private function backfillFromId(string $uuidColumn, string $idColumn, string $referenceTable): void
    {
        if (
            ! Schema::hasColumn('factures', $uuidColumn)
            || ! Schema::hasColumn('factures', $idColumn)
            || ! Schema::hasTable($referenceTable)
            || ! Schema::hasColumn($referenceTable, 'uuid')
        ) {
            return;
        }

        DB::table('factures')
            ->whereNull($uuidColumn)
            ->whereNotNull($idColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($uuidColumn, $idColumn, $referenceTable): void {
                foreach ($rows as $row) {
                    $uuid = DB::table($referenceTable)
                        ->where('id', $row->{$idColumn})
                        ->value('uuid');

                    if ($uuid === null) {
                        continue;
                    }

                    DB::table('factures')
                        ->where('id', $row->id)
                        ->update([$uuidColumn => $uuid]);
                }
            });
    }
};
