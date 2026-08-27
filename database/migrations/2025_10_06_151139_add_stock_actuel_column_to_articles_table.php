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
        if (!Schema::hasTable('articles')) {
            return;
        }

        // Ajouter la colonne seulement si elle n'existe pas
        if (!Schema::hasColumn('articles', 'stock_actuel')) {
            $afterColumn = 'stock_max';
            if (!Schema::hasColumn('articles', 'stock_max')) {
                $afterColumn = 'stock_min';
                if (!Schema::hasColumn('articles', 'stock_min')) {
                    $afterColumn = null;
                }
            }

            Schema::table('articles', function (Blueprint $table) use ($afterColumn) {
                if ($afterColumn) {
                    $table->decimal('stock_actuel', 10, 2)->default(0)->after($afterColumn);
                } else {
                    $table->decimal('stock_actuel', 10, 2)->default(0);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('articles')) {
            return;
        }

        // Supprimer la colonne seulement si elle existe
        if (Schema::hasColumn('articles', 'stock_actuel')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->dropColumn('stock_actuel');
            });
        }
    }
};
