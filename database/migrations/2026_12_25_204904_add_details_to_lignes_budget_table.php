<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lignes_budget')) {
            return;
        }

        Schema::table('lignes_budget', function (Blueprint $table) {
            if (! Schema::hasColumn('lignes_budget', 'compte_general')) {
                $table->string('compte_general', 20)->nullable()->after('compte');
            }
            if (! Schema::hasColumn('lignes_budget', 'intitule')) {
                $table->string('intitule')->nullable()->after('compte_general');
            }
            if (! Schema::hasColumn('lignes_budget', 'nature')) {
                $table->string('nature', 20)->nullable()->after('intitule');
            }
            if (! Schema::hasColumn('lignes_budget', 'mode_prevision')) {
                $table->string('mode_prevision', 20)->nullable()->after('nature');
            }
            if (! Schema::hasColumn('lignes_budget', 'repartition_mensuelle')) {
                $table->json('repartition_mensuelle')->nullable()->after('mode_prevision');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lignes_budget')) {
            return;
        }

        Schema::table('lignes_budget', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('lignes_budget', 'repartition_mensuelle') ? 'repartition_mensuelle' : null,
                Schema::hasColumn('lignes_budget', 'mode_prevision') ? 'mode_prevision' : null,
                Schema::hasColumn('lignes_budget', 'nature') ? 'nature' : null,
                Schema::hasColumn('lignes_budget', 'intitule') ? 'intitule' : null,
                Schema::hasColumn('lignes_budget', 'compte_general') ? 'compte_general' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
