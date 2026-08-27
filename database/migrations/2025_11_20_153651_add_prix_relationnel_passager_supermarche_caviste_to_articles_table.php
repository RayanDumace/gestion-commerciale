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

        Schema::table('articles', function (Blueprint $table) {
            if (!Schema::hasColumn('articles', 'prix_relationnel')) {
                $table->decimal('prix_relationnel', 15, 2)->nullable()->after('prix_detailant')->comment('Prix de vente HT pour les clients relationnels');
            }
            if (!Schema::hasColumn('articles', 'prix_passager')) {
                $table->decimal('prix_passager', 15, 2)->nullable()->after('prix_relationnel')->comment('Prix de vente HT pour les passagers');
            }
            if (!Schema::hasColumn('articles', 'prix_supermarche')) {
                $table->decimal('prix_supermarche', 15, 2)->nullable()->after('prix_passager')->comment('Prix de vente HT pour les supermarchés');
            }
            if (!Schema::hasColumn('articles', 'prix_caviste')) {
                $table->decimal('prix_caviste', 15, 2)->nullable()->after('prix_supermarche')->comment('Prix de vente HT pour les cavistes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('articles')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('articles', 'prix_relationnel')) {
                $columnsToDrop[] = 'prix_relationnel';
            }
            if (Schema::hasColumn('articles', 'prix_passager')) {
                $columnsToDrop[] = 'prix_passager';
            }
            if (Schema::hasColumn('articles', 'prix_supermarche')) {
                $columnsToDrop[] = 'prix_supermarche';
            }
            if (Schema::hasColumn('articles', 'prix_caviste')) {
                $columnsToDrop[] = 'prix_caviste';
            }
            
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
