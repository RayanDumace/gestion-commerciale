<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('budget_lignes')) {
            return;
        }

        Schema::table('budget_lignes', function (Blueprint $table) {
            if (! Schema::hasColumn('budget_lignes', 'compte_general')) {
                $table->string('compte_general', 20)->nullable()->after('compte');
            }
            if (! Schema::hasColumn('budget_lignes', 'intitule')) {
                $table->string('intitule')->nullable()->after('compte_general');
            }
            if (! Schema::hasColumn('budget_lignes', 'nature')) {
                $table->string('nature', 20)->nullable()->after('intitule'); // charge|produit
            }
            if (! Schema::hasColumn('budget_lignes', 'mode_prevision')) {
                $table->string('mode_prevision', 20)->nullable()->after('nature'); // montant|quantite
            }
            if (! Schema::hasColumn('budget_lignes', 'repartition_mensuelle')) {
                $table->json('repartition_mensuelle')->nullable()->after('mode_prevision');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('budget_lignes')) {
            return;
        }

        Schema::table('budget_lignes', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('budget_lignes', 'repartition_mensuelle') ? 'repartition_mensuelle' : null,
                Schema::hasColumn('budget_lignes', 'mode_prevision') ? 'mode_prevision' : null,
                Schema::hasColumn('budget_lignes', 'nature') ? 'nature' : null,
                Schema::hasColumn('budget_lignes', 'intitule') ? 'intitule' : null,
                Schema::hasColumn('budget_lignes', 'compte_general') ? 'compte_general' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
