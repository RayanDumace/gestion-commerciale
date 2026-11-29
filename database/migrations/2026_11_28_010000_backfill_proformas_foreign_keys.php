<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les proformas importées ont conservé l'UUID de leur facture ou de leur
     * bon de commande alors que la clé legacy est restée null.
     */
    public function up(): void
    {
        $this->backfillFromUuid('facture_id', 'facture_uuid', 'factures');
        $this->backfillFromUuid('bon_commande_id', 'bon_commande_uuid', 'bons_commande');
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function backfillFromUuid(string $idColumn, string $uuidColumn, string $referenceTable): void
    {
        if (
            ! Schema::hasTable('proformas')
            || ! Schema::hasColumn('proformas', $idColumn)
            || ! Schema::hasColumn('proformas', $uuidColumn)
            || ! Schema::hasTable($referenceTable)
            || ! Schema::hasColumn($referenceTable, 'uuid')
        ) {
            return;
        }

        DB::table('proformas')
            ->whereNull($idColumn)
            ->whereNotNull($uuidColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($idColumn, $uuidColumn, $referenceTable): void {
                foreach ($rows as $row) {
                    $id = DB::table($referenceTable)
                        ->where('uuid', $row->{$uuidColumn})
                        ->value('id');

                    if ($id === null) {
                        continue;
                    }

                    DB::table('proformas')
                        ->where('id', $row->id)
                        ->update([$idColumn => $id]);
                }
            });
    }
};
