<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        // 1. S'assurer que la règle compte_precompte existe en base (societe_uuid null)
        if ($schema->hasTable('parametres_comptabilisation') && $schema->hasColumn('parametres_comptabilisation', 'cle')) {
            $existe = DB::table('parametres_comptabilisation')
                ->where('cle', 'compte_precompte')
                ->whereNull('societe_uuid')
                ->exists();

            if (! $existe) {
                DB::table('parametres_comptabilisation')->insert([
                    'uuid' => (string) Str::uuid(),
                    'societe_uuid' => null,
                    'cle' => 'compte_precompte',
                    'valeur' => '4458',
                    'type' => 'string',
                    'actif' => true,
                    'version' => 1,
                    'description' => 'Compte de précompte (SYSCOHADA révisé)',
                    'created_by_uuid' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 2. Migrer le taux TVA par défaut de parametres_comptables_mp vers 19.25 si nécessaire
        if ($schema->hasTable('parametres_comptables_mp') && $schema->hasColumn('parametres_comptables_mp', 'taux_tva_defaut')) {
            $schema->table('parametres_comptables_mp', function (Blueprint $table): void {
                $table->decimal('taux_tva_defaut', 5, 2)->default(19.25)->change();
            });
        }

        // 3. S'assurer que l'index composite existe sur ecritures_comptables
        if ($schema->hasTable('ecritures_comptables')) {
            $nomsIndex = collect($schema->getIndexes('ecritures_comptables'))->pluck('name')->all();
            $index = 'ecritures_comptables_societe_exercice_journal_date_index';

            if (! in_array($index, $nomsIndex, true)) {
                $schema->table('ecritures_comptables', function (Blueprint $table) use ($index): void {
                    $table->index(['societe_uuid', 'exercice_uuid', 'journal_uuid', 'date_ecriture'], $index);
                });
            }
        }
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());

        if ($schema->hasTable('ecritures_comptables')) {
            $nomsIndex = collect($schema->getIndexes('ecritures_comptables'))->pluck('name')->all();
            $index = 'ecritures_comptables_societe_exercice_journal_date_index';

            if (in_array($index, $nomsIndex, true)) {
                $schema->table('ecritures_comptables', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index);
                });
            }
        }
    }
};
