<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inventaires')) {
            Schema::table('inventaires', function (Blueprint $table): void {
                if (! Schema::hasColumn('inventaires', 'origine')) {
                    $table->string('origine')->default('manuel')->after('statut');
                }

                if (! Schema::hasColumn('inventaires', 'fichier_importe')) {
                    $table->string('fichier_importe')->nullable()->after('origine');
                }

                if (! Schema::hasColumn('inventaires', 'importe_le')) {
                    $table->timestamp('importe_le')->nullable()->after('fichier_importe');
                }
            });
        }

        if (Schema::hasTable('ligne_inventaires')) {
            Schema::table('ligne_inventaires', function (Blueprint $table): void {
                if (! Schema::hasColumn('ligne_inventaires', 'entree_theorique_id')) {
                    $table->unsignedBigInteger('entree_theorique_id')->nullable()->after('sortie_stock_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ligne_inventaires')) {
            Schema::table('ligne_inventaires', function (Blueprint $table): void {
                if (Schema::hasColumn('ligne_inventaires', 'entree_theorique_id')) {
                    $table->dropColumn('entree_theorique_id');
                }
            });
        }

        if (Schema::hasTable('inventaires')) {
            Schema::table('inventaires', function (Blueprint $table): void {
                foreach (['importe_le', 'fichier_importe', 'origine'] as $column) {
                    if (Schema::hasColumn('inventaires', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
