<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('parametre_societes')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            if (! Schema::hasColumn('parametre_societes', 'forme_juridique')) {
                $table->string('forme_juridique', 100)->nullable()->after('activite');
            }
            if (! Schema::hasColumn('parametre_societes', 'rcc')) {
                $table->string('rcc', 100)->nullable()->after('siret');
            }
            if (! Schema::hasColumn('parametre_societes', 'nui')) {
                $table->string('nui', 100)->nullable()->after('rcc');
            }
            if (! Schema::hasColumn('parametre_societes', 'tva_autre')) {
                $table->string('tva_autre', 100)->nullable()->after('nui');
            }
            if (! Schema::hasColumn('parametre_societes', 'capital_social')) {
                $table->string('capital_social', 100)->nullable()->after('forme_juridique');
            }
            if (! Schema::hasColumn('parametre_societes', 'code_postal')) {
                $table->string('code_postal', 30)->nullable()->after('bp');
            }
            if (! Schema::hasColumn('parametre_societes', 'ville')) {
                $table->string('ville', 100)->nullable()->after('code_postal');
            }
            if (! Schema::hasColumn('parametre_societes', 'region')) {
                $table->string('region', 100)->nullable()->after('ville');
            }
            if (! Schema::hasColumn('parametre_societes', 'pays')) {
                $table->string('pays', 100)->nullable()->after('region');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('parametre_societes')) {
            return;
        }

        $columns = ['forme_juridique', 'rcc', 'nui', 'tva_autre', 'capital_social', 'code_postal', 'ville', 'region', 'pays'];
        $toDrop = array_values(array_filter($columns, fn ($c) => Schema::hasColumn('parametre_societes', $c)));

        if ($toDrop !== []) {
            Schema::table('parametre_societes', function (Blueprint $table) use ($toDrop) {
                $table->dropColumn($toDrop);
            });
        }
    }
};
