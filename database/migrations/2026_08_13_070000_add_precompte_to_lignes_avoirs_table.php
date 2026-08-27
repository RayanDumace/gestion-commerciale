<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lignes_avoirs', function (Blueprint $table) {
            if (! Schema::hasColumn('lignes_avoirs', 'taux_precompte')) {
                $table->decimal('taux_precompte', 5, 2)->default(0)->after('montant_tva');
            }

            if (! Schema::hasColumn('lignes_avoirs', 'montant_precompte')) {
                $table->decimal('montant_precompte', 15, 2)->default(0)->after('taux_precompte');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lignes_avoirs', function (Blueprint $table) {
            $colonnes = [];

            if (Schema::hasColumn('lignes_avoirs', 'montant_precompte')) {
                $colonnes[] = 'montant_precompte';
            }

            if (Schema::hasColumn('lignes_avoirs', 'taux_precompte')) {
                $colonnes[] = 'taux_precompte';
            }

            if ($colonnes !== []) {
                $table->dropColumn($colonnes);
            }
        });
    }
};
