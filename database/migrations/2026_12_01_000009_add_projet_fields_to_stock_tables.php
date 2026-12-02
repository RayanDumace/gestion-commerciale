<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['sorties_stock', 'entrees_stock'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'reference_evenement')) {
                    $table->string('reference_evenement', 96)->nullable()->after('numero');
                }
                if (! Schema::hasColumn($tableName, 'tache_id')) {
                    $table->unsignedBigInteger('tache_id')->nullable()->after('reference_evenement');
                }
                if (! Schema::hasColumn($tableName, 'tache_uuid')) {
                    $table->uuid('tache_uuid')->nullable()->after('tache_id');
                }

                $table->index('reference_evenement');
                $table->index('tache_uuid');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'tache_uuid')) {
                    $table->dropIndex(['tache_uuid']);
                }
                if (Schema::hasColumn($tableName, 'reference_evenement')) {
                    $table->dropIndex(['reference_evenement']);
                }
                if (Schema::hasColumn($tableName, 'tache_uuid')) {
                    $table->dropColumn('tache_uuid');
                }
                if (Schema::hasColumn($tableName, 'tache_id')) {
                    $table->dropColumn('tache_id');
                }
                if (Schema::hasColumn($tableName, 'reference_evenement')) {
                    $table->dropColumn('reference_evenement');
                }
            });
        }
    }
};
