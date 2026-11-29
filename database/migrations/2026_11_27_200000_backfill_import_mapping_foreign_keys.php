<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les imports ont laissé des clés étrangères à null à cause des dépendances circulaires.
     * Les codes PR/BC/FA partagent le même suffixe : il permet de reconnecter les documents
     * sans deviner quand la correspondance est ambiguë.
     */
    public function up(): void
    {
        $this->backfill('bons_commande', 'code_bon_commande', 'proforma_uuid', 'proformas', 'code_proforma', 'uuid');
        $this->backfill('proformas', 'code_proforma', 'bon_commande_uuid', 'bons_commande', 'code_bon_commande', 'uuid');

        $this->backfill('proformas', 'code_proforma', 'facture_uuid', 'factures', 'code_facture', 'uuid');
        $this->backfill('bons_commande', 'code_bon_commande', 'facture_uuid', 'factures', 'code_facture', 'uuid');

        $this->backfill('factures', 'code_facture', 'source_proforma_id', 'proformas', 'code_proforma', 'id');
        $this->backfill('factures', 'code_facture', 'source_bon_commande_id', 'bons_commande', 'code_bon_commande', 'id');

        $this->backfill('bons_commande', 'code_bon_commande', 'commercial_uuid', 'proformas', 'code_proforma', 'commercial_uuid');
        $this->backfill('bons_commande', 'code_bon_commande', 'commercial_uuid', 'factures', 'code_facture', 'commercial_uuid');
        $this->backfill('factures', 'code_facture', 'commercial_uuid', 'bons_commande', 'code_bon_commande', 'commercial_uuid');
        $this->backfill('factures', 'code_facture', 'commercial_uuid', 'proformas', 'code_proforma', 'commercial_uuid');
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function backfill(
        string $sourceTable,
        string $sourceCodeColumn,
        string $targetColumn,
        string $targetTable,
        string $targetCodeColumn,
        string $targetValueColumn,
    ): void {
        if (
            ! Schema::hasTable($sourceTable)
            || ! Schema::hasColumn($sourceTable, $sourceCodeColumn)
            || ! Schema::hasColumn($sourceTable, $targetColumn)
            || ! Schema::hasTable($targetTable)
            || ! Schema::hasColumn($targetTable, $targetCodeColumn)
            || ! Schema::hasColumn($targetTable, $targetValueColumn)
        ) {
            return;
        }

        $valuesBySuffix = $this->valuesBySuffix($targetTable, $targetCodeColumn, $targetValueColumn);

        if ($valuesBySuffix === []) {
            return;
        }

        DB::table($sourceTable)
            ->whereNull($targetColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($sourceCodeColumn, $targetColumn, $valuesBySuffix, $sourceTable): void {
                foreach ($rows as $row) {
                    $suffix = $this->codeSuffix($row->{$sourceCodeColumn} ?? null);

                    if ($suffix === '' || ! array_key_exists($suffix, $valuesBySuffix)) {
                        continue;
                    }

                    DB::table($sourceTable)
                        ->where('id', $row->id)
                        ->update([$targetColumn => $valuesBySuffix[$suffix]]);
                }
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function valuesBySuffix(string $table, string $codeColumn, string $valueColumn): array
    {
        $columns = array_values(array_filter(
            ['id', $codeColumn, $valueColumn],
            fn (string $column): bool => Schema::hasColumn($table, $column),
        ));

        $values = [];
        $ambiguousSuffixes = [];
        $query = DB::table($table)->select($columns);

        if (in_array('id', $columns, true)) {
            $query->orderBy('id');
        }

        foreach ($query->get() as $row) {
            $suffix = $this->codeSuffix($row->{$codeColumn} ?? null);
            $value = $row->{$valueColumn} ?? null;

            if ($suffix === '' || $value === null) {
                continue;
            }

            if (! array_key_exists($suffix, $values)) {
                $values[$suffix] = $value;
            } elseif ($values[$suffix] !== $value) {
                $ambiguousSuffixes[$suffix] = true;
            }
        }

        foreach (array_keys($ambiguousSuffixes) as $suffix) {
            unset($values[$suffix]);
        }

        return $values;
    }

    private function codeSuffix(mixed $code): string
    {
        if (! is_string($code)) {
            return '';
        }

        $code = strtoupper(trim($code));

        return strlen($code) > 2 ? substr($code, 2) : '';
    }
};
