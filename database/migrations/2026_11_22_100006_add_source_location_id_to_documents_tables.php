<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['factures', 'proformas', 'bons_commande', 'bordereaux_livraison'];

        foreach ($tables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'source_location_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('source_location_id')->nullable()->after('id');
                $table->index('source_location_id');
            });
        }
    }

    public function down(): void
    {
        $tables = ['factures', 'proformas', 'bons_commande', 'bordereaux_livraison'];

        foreach ($tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'source_location_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex([$tableName.'_source_location_id_index']);
                $table->dropColumn('source_location_id');
            });
        }
    }
};
