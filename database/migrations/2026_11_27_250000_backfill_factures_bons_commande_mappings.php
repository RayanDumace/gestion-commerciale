<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reconnecte les factures et bons de commande dont les UUID sont déjà
     * renseignés, puis applique le commercial défaut aux documents restés
     * sans commercial après import.
     */
    public function up(): void
    {
        $this->backfillFromUuid('factures', 'commercial_id', 'commercial_uuid', 'commerciaux');
        $this->backfillFromUuid('bons_commande', 'proforma_id', 'proforma_uuid', 'proformas');
        $this->backfillFromUuid('bons_commande', 'facture_id', 'facture_uuid', 'factures');
        $this->backfillFromUuid('bons_commande', 'commercial_id', 'commercial_uuid', 'commerciaux');

        $this->applyDefaultCommercial('factures');
        $this->applyDefaultCommercial('bons_commande');
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function backfillFromUuid(
        string $table,
        string $idColumn,
        string $uuidColumn,
        string $referenceTable,
    ): void {
        if (
            ! Schema::hasTable($table)
            || ! Schema::hasColumn($table, $idColumn)
            || ! Schema::hasColumn($table, $uuidColumn)
            || ! Schema::hasTable($referenceTable)
            || ! Schema::hasColumn($referenceTable, 'uuid')
        ) {
            return;
        }

        DB::table($table)
            ->whereNull($idColumn)
            ->whereNotNull($uuidColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table, $idColumn, $uuidColumn, $referenceTable): void {
                foreach ($rows as $row) {
                    $id = DB::table($referenceTable)
                        ->where('uuid', $row->{$uuidColumn})
                        ->value('id');

                    if ($id === null) {
                        continue;
                    }

                    DB::table($table)
                        ->where('id', $row->id)
                        ->update([$idColumn => $id]);
                }
            });
    }

    private function applyDefaultCommercial(string $table): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasTable('commerciaux')) {
            return;
        }

        $hasId = Schema::hasColumn($table, 'commercial_id');
        $hasUuid = Schema::hasColumn($table, 'commercial_uuid');

        if (! $hasId && ! $hasUuid) {
            return;
        }

        $uuid = config('import.default_commercial_uuid');
        $id = config('import.default_commercial_id');

        if (blank($uuid) && blank($id)) {
            return;
        }

        $query = DB::table('commerciaux');

        if (filled($uuid) && Schema::hasColumn('commerciaux', 'uuid')) {
            $query->where('uuid', $uuid);
        } elseif (filled($id)) {
            $query->where('id', $id);
        } else {
            return;
        }

        $commercial = $query->first();

        if ($commercial === null) {
            throw new RuntimeException('Le commercial défaut configuré est introuvable dans la table commerciaux.');
        }

        $values = [];

        if ($hasId) {
            $values['commercial_id'] = $commercial->id;
        }

        if ($hasUuid && isset($commercial->uuid)) {
            $values['commercial_uuid'] = $commercial->uuid;
        }

        $documents = DB::table($table);

        if ($hasId) {
            $documents->whereNull('commercial_id');
        }

        if ($hasUuid) {
            $documents->whereNull('commercial_uuid');
        }

        $documents->update($values);
    }
};
