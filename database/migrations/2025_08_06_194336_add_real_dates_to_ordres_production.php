<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ordres_production')) {
            return;
        }

        Schema::table('ordres_production', function (Blueprint $table) {
            // Vérifier quelle colonne utiliser comme référence
            $afterColumn = null;
            if (Schema::hasColumn('ordres_production', 'date_fin_prevue')) {
                $afterColumn = 'date_fin_prevue';
            } elseif (Schema::hasColumn('ordres_production', 'date_fin')) {
                $afterColumn = 'date_fin';
            } elseif (Schema::hasColumn('ordres_production', 'date_debut')) {
                $afterColumn = 'date_debut';
            } elseif (Schema::hasColumn('ordres_production', 'statut')) {
                $afterColumn = 'statut';
            }

            if (!Schema::hasColumn('ordres_production', 'date_debut_reelle')) {
                if ($afterColumn) {
                    $table->timestamp('date_debut_reelle')->nullable()->after($afterColumn);
                } else {
                    $table->timestamp('date_debut_reelle')->nullable();
                }
            }

            if (!Schema::hasColumn('ordres_production', 'date_fin_reelle')) {
                if (Schema::hasColumn('ordres_production', 'date_debut_reelle')) {
                    $table->timestamp('date_fin_reelle')->nullable()->after('date_debut_reelle');
                } elseif ($afterColumn) {
                    $table->timestamp('date_fin_reelle')->nullable()->after($afterColumn);
                } else {
                    $table->timestamp('date_fin_reelle')->nullable();
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ordres_production', function (Blueprint $table) {
            $table->dropColumn(['date_debut_reelle', 'date_fin_reelle']);
        });
    }
};
