<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Certains documents importés n'ont ni UUID ni code déductible du suffixe,
     * mais portent encore le code exact du proforma dans reference_externe.
     */
    public function up(): void
    {
        $this->backfillFromReference('factures', 'source_proforma_id');
        $this->backfillFromReference('bons_commande', 'proforma_id');
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function backfillFromReference(string $table, string $idColumn): void
    {
        if (
            ! Schema::hasTable($table)
            || ! Schema::hasColumn($table, $idColumn)
            || ! Schema::hasColumn($table, 'reference_externe')
            || ! Schema::hasTable('proformas')
            || ! Schema::hasColumn('proformas', 'code_proforma')
        ) {
            return;
        }

        $proformaIds = [];
        $ambiguousCodes = [];

        foreach (DB::table('proformas')->whereNotNull('code_proforma')->get(['id', 'code_proforma']) as $row) {
            $code = strtoupper(trim((string) $row->code_proforma));

            if ($code === '') {
                continue;
            }

            if (! array_key_exists($code, $proformaIds)) {
                $proformaIds[$code] = $row->id;
            } elseif ($proformaIds[$code] !== $row->id) {
                $ambiguousCodes[$code] = true;
            }
        }

        foreach (array_keys($ambiguousCodes) as $code) {
            unset($proformaIds[$code]);
        }

        if ($proformaIds === []) {
            return;
        }

        DB::table($table)
            ->whereNull($idColumn)
            ->whereNotNull('reference_externe')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table, $idColumn, $proformaIds): void {
                foreach ($rows as $row) {
                    $code = strtoupper(trim((string) $row->reference_externe));

                    if ($code === '' || ! array_key_exists($code, $proformaIds)) {
                        continue;
                    }

                    DB::table($table)
                        ->where('id', $row->id)
                        ->update([$idColumn => $proformaIds[$code]]);
                }
            });
    }
};
